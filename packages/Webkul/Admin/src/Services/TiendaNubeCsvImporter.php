<?php

namespace Webkul\Admin\Services;

use Illuminate\Support\Str;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Attribute\Repositories\AttributeOptionRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Category\Models\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Core\Repositories\ChannelRepository;
use Webkul\Inventory\Repositories\InventorySourceRepository;
use Webkul\Product\Repositories\ProductRepository;

class TiendaNubeCsvImporter
{
    /**
     * CSV column map (0-indexed).
     */
    protected const COL = [
        'url_key'           => 0,
        'name'              => 1,
        'categories'        => 2,
        'prop1_name'        => 3,
        'prop1_value'       => 4,
        'prop2_name'        => 5,
        'prop2_value'       => 6,
        'prop3_name'        => 7,
        'prop3_value'       => 8,
        'price'             => 9,
        'special_price'     => 10,
        'weight'            => 11,
        'height'            => 12,
        'width'             => 13,
        'depth'             => 14,
        'stock'             => 15,
        'sku'               => 16,
        'barcode'           => 17,
        'visible'           => 18,
        'free_shipping'     => 19,
        'description'       => 20,
        'tags'              => 21,
        'meta_title'        => 22,
        'meta_description'  => 23,
        'brand'             => 24,
        'is_physical'       => 25,
        'mpn'               => 26,
        'gender'            => 27,
        'age_range'         => 28,
        'cost'              => 29,
    ];

    protected int $defaultFamilyId;

    protected int $defaultInventorySourceId;

    protected int $defaultChannelId;

    protected int $rootCategoryId = 1;

    protected string $locale;

    public function __construct(
        protected CategoryRepository $categoryRepository,
        protected ProductRepository $productRepository,
        protected AttributeFamilyRepository $familyRepository,
        protected AttributeRepository $attributeRepository,
        protected AttributeOptionRepository $attributeOptionRepository,
        protected InventorySourceRepository $inventorySourceRepository,
        protected ChannelRepository $channelRepository,
    ) {
        $this->defaultFamilyId          = (int) $this->familyRepository->findOneByField('code', 'default')?->id ?? 1;
        $this->defaultInventorySourceId = (int) $this->inventorySourceRepository->first()?->id ?? 1;
        $defaultChannel                 = $this->channelRepository->first();
        $this->defaultChannelId         = (int) $defaultChannel?->id ?? 1;
        // Use the channel's default locale (not app.fallback_locale which may differ)
        $this->locale                   = $defaultChannel?->default_locale?->code ?? config('app.locale', 'es');
    }

    // ─────────────────────────────────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Parse the CSV and return statistics without writing to DB.
     */
    public function preview(string $filePath): array
    {
        $groups        = $this->parseGroups($filePath);
        $newProducts   = 0;
        $existProducts = 0;
        $catTree       = [];   // keyed by parent name
        $seenChildren  = [];
        $errors        = [];

        foreach ($groups as $group) {
            $row = $group['product'];
            $sku = $this->resolveSku($row);

            if ($this->productRepository->findOneByField('sku', $sku)) {
                $existProducts++;
            } else {
                $newProducts++;
            }

            if (! empty($row[self::COL['categories']])) {
                foreach ($this->splitCategoryPaths($row[self::COL['categories']]) as $path) {
                    if (empty($path)) {
                        continue;
                    }

                    $parent = $path[0];

                    if (! array_key_exists($parent, $catTree)) {
                        $catTree[$parent] = [
                            'name'     => $parent,
                            'is_new'   => ! $this->categoryNameExists($parent),
                            'children' => [],
                        ];
                    }

                    for ($i = 1; $i < count($path); $i++) {
                        $child    = $path[$i];
                        $childKey = $parent.'||'.$child;

                        if (! isset($seenChildren[$childKey])) {
                            $seenChildren[$childKey]          = true;
                            $catTree[$parent]['children'][] = [
                                'name'   => $child,
                                'is_new' => ! $this->categoryNameExists($child),
                            ];
                        }
                    }
                }
            }
        }

        $newCatCount = array_reduce(
            $catTree,
            fn ($carry, $c) => $carry
                + ($c['is_new'] ? 1 : 0)
                + count(array_filter($c['children'], fn ($ch) => $ch['is_new'])),
            0
        );

        return [
            'total_groups'    => count($groups),
            'new_products'    => $newProducts,
            'update_products' => $existProducts,
            'new_cat_count'   => $newCatCount,
            'new_categories'  => array_values($catTree),
            'errors'          => $errors,
        ];
    }

    /**
     * Execute the full import. Returns a result summary.
     */
    public function import(string $filePath): array
    {
        $groups  = $this->parseGroups($filePath);
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors  = [];

        foreach ($groups as $group) {
            try {
                $row         = $group['product'];
                $categoryIds = [];

                if (! empty($row[self::COL['categories']])) {
                    $categoryIds = $this->resolveCategories($row[self::COL['categories']]);
                }

                $hasVariants = count($group['variants']) > 0;

                if ($hasVariants) {
                    $result = $this->upsertConfigurableProduct($row, $group['variants'], $categoryIds);
                } else {
                    $result = $this->upsertSimpleProduct($row, $categoryIds);
                }

                if ($result === 'created') {
                    $created++;
                } elseif ($result === 'updated') {
                    $updated++;
                } else {
                    $skipped++;
                }
            } catch (\Throwable $e) {
                $errors[] = [
                    'row'   => $row[self::COL['name']] ?? '?',
                    'error' => $e->getMessage(),
                ];
            }
        }

        // Rebuild price/inventory index and product_flat so products appear in the catalog
        \Illuminate\Support\Facades\Artisan::call('indexer:index');
        app(\Webkul\Product\Helpers\Indexers\Flat::class)->reindexFull();

        return compact('created', 'updated', 'skipped', 'errors');
    }

    // ─────────────────────────────────────────────────────────────────────
    // Parsing
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Read the CSV and group rows: product row + its variant rows.
     *
     * @return array<int, array{product: array, variants: array<int, array>}>
     */
    protected function parseGroups(string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        // Detect encoding and re-open with BOM skip
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        // Skip header row
        fgetcsv($handle, 0, ';');

        $groups      = [];
        $currentKey  = null;

        while (($raw = fgetcsv($handle, 0, ';')) !== false) {
            if (empty($raw) || (count($raw) === 1 && trim($raw[0]) === '')) {
                continue;
            }

            // Convert to UTF-8 if the CSV is Windows-1252 / Latin-1 (common in TiendaNube exports)
            $raw = array_map(function ($field) {
                if ($field !== '' && ! mb_check_encoding($field, 'UTF-8')) {
                    return mb_convert_encoding($field, 'UTF-8', 'Windows-1252');
                }

                return $field;
            }, $raw);

            // Pad short rows
            while (count($raw) < 30) {
                $raw[] = '';
            }

            $hasCategory = ! empty(trim($raw[self::COL['categories']]));

            if ($hasCategory) {
                // New product group
                $currentKey            = $raw[self::COL['url_key']];
                $groups[$currentKey]   = ['product' => $raw, 'variants' => []];
            } else {
                // Variant row — attach to last product
                if ($currentKey !== null) {
                    $groups[$currentKey]['variants'][] = $raw;
                }
            }
        }

        fclose($handle);

        return array_values($groups);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Categories
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Resolve (find or create) all categories from a raw categories string.
     * Returns an array of category IDs.
     */
    protected function resolveCategories(string $raw): array
    {
        $ids = [];

        foreach ($this->splitCategoryPaths($raw) as $path) {
            $parentId = $this->rootCategoryId;

            foreach ($path as $name) {
                $category = $this->findCategoryByNameAndParent($name, $parentId);

                if (! $category) {
                    $category = $this->createCategory($name, $parentId);
                }

                $parentId = $category->id;
            }

            /** @var \Webkul\Category\Models\Category $category */
            $ids[] = $category->id;
        }

        return array_unique($ids);
    }

    /**
     * Split raw categories string into an array of path arrays.
     * "TV\, AUDIO > TVs, ELECTRODOMÉSTICOS > Lavado"
     *  → [['TV, AUDIO', 'TVs'], ['ELECTRODOMÉSTICOS', 'Lavado']]
     */
    protected function splitCategoryPaths(string $raw): array
    {
        // TiendaNube escapes commas inside category names as "\,"
        // We replace them with a placeholder, split by unescaped comma, then restore.
        $placeholder = "\x00COMMA\x00";
        $safe        = str_replace('\\,', $placeholder, $raw);
        $blocks      = explode(',', $safe);
        $paths       = [];

        foreach ($blocks as $block) {
            $block = str_replace($placeholder, ',', $block);
            $parts = array_map('trim', explode('>', $block));
            $parts = array_filter($parts, fn ($p) => $p !== '');

            if ($parts) {
                $paths[] = array_values($parts);
            }
        }

        return $paths;
    }

    protected function findCategoryByNameAndParent(string $name, int $parentId): ?Category
    {
        return Category::where('parent_id', $parentId)
            ->whereHas('translations', fn ($q) => $q->where('name', $name))
            ->first();
    }

    protected function categoryNameExists(string $name): bool
    {
        return Category::whereHas('translations', fn ($q) => $q->where('name', $name))->exists();
    }

    protected function createCategory(string $name, int $parentId): Category
    {
        $slug = $this->uniqueSlug(Str::slug($name));

        $data = [
            'locale'     => $this->locale,
            'name'       => $name,
            'slug'       => $slug,
            'parent_id'  => $parentId,
            'status'     => 1,
            'position'   => 1,
            'channel_id' => $this->defaultChannelId,
        ];

        return $this->categoryRepository->create($data);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Products
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Create or update a simple product.
     */
    protected function upsertSimpleProduct(array $row, array $categoryIds): string
    {
        $sku      = $this->resolveSku($row);
        $existing = $this->productRepository->findOneByField('sku', $sku);

        $data = $this->buildProductData($row, 'simple', $categoryIds);
        $data['inventories'] = [$this->defaultInventorySourceId => (int) ($row[self::COL['stock']] ?: 0)];

        if ($existing) {
            $this->productRepository->update($data, $existing->id);

            return 'updated';
        }

        $this->productRepository->create($data);

        return 'created';
    }

    /**
     * Create or update a configurable product with its variants.
     */
    protected function upsertConfigurableProduct(array $row, array $variants, array $categoryIds): string
    {
        $sku     = $this->resolveSku($row);
        $existing = $this->productRepository->findOneByField('sku', $sku);

        // Collect all unique prop names + values across the product row and all variant rows
        $propData = $this->collectPropValues($row, $variants);

        if (empty($propData)) {
            // No variant attributes detected — fall back to simple product
            return $this->upsertSimpleProduct($row, $categoryIds);
        }

        // Resolve (find or create) Bagisto attributes and their options
        // $superAttrIds : ['attr_code' => [optId1, optId2, ...]]
        // $optIdMap     : ['attr_code:value' => optId]
        $superAttrIds = [];
        $optIdMap     = [];

        foreach ($propData as $code => $info) {
            $attr = $this->resolveSelectAttribute($code, $info['name']);
            $ids  = [];

            foreach ($info['values'] as $val) {
                $opt           = $this->resolveAttributeOption($attr, $val);
                $ids[]         = $opt->id;
                $optIdMap[$code.':'.$val] = $opt->id;
            }

            $superAttrIds[$code] = $ids;
        }

        $data                    = $this->buildProductData($row, 'configurable', $categoryIds);
        $data['super_attributes'] = $superAttrIds;

        if ($existing) {
            $this->productRepository->update($data, $existing->id);

            return 'updated';
        }

        // create() auto-generates permutation variants with default data
        $product = $this->productRepository->create($data);

        // Update auto-created variants with real price / stock from the CSV rows
        $this->syncVariantData($product, $row, $variants, $propData, $optIdMap);

        return 'created';
    }

    /**
     * Build the common product data array.
     */
    protected function buildProductData(array $row, string $type, array $categoryIds): array
    {
        $name  = trim($row[self::COL['name']]);
        $price = $this->parsePrice($row[self::COL['price']]);

        return [
            'type'                 => $type,
            'attribute_family_id'  => $this->defaultFamilyId,
            'sku'                  => $this->resolveSku($row),
            // Translatable fields
            'locale'               => $this->locale,
            'name'                 => $name,
            'url_key'              => $this->uniqueUrlKey($row[self::COL['url_key']] ?: Str::slug($name)),
            'description'          => $row[self::COL['description']] ?: $name,
            'short_description'    => $this->makeShortDescription($row[self::COL['description']], $name),
            'meta_title'           => $row[self::COL['meta_title']] ?: $name,
            'meta_description'     => $row[self::COL['meta_description']] ?: '',
            'meta_keywords'        => $row[self::COL['tags']] ?: '',
            // Pricing
            'price'                => $price,
            'special_price'        => $this->parsePrice($row[self::COL['special_price']]),
            'cost'                 => $this->parsePrice($row[self::COL['cost']]),
            // Physical
            'weight'               => (float) str_replace(',', '.', $row[self::COL['weight']]),
            // Status
            'status'               => strtoupper(trim($row[self::COL['visible']])) === 'SI' ? 1 : 0,
            'visible_individually' => 1,
            'new'                  => 1,
            'guest_checkout'       => 1,
            // Relations
            'categories'           => $categoryIds,
            'channels'             => [$this->defaultChannelId],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Columns that hold property name / value pairs in TiendaNube CSV.
     * Format: [nameColIndex => valueColIndex]
     */
    protected function propCols(): array
    {
        return [
            self::COL['prop1_name'] => self::COL['prop1_value'],
            self::COL['prop2_name'] => self::COL['prop2_value'],
            self::COL['prop3_name'] => self::COL['prop3_value'],
        ];
    }

    /**
     * Collect all unique property names and their distinct values from the
     * product row + all variant rows.
     *
     * Returns: ['color' => ['name' => 'Color', 'values' => ['Rojo', 'Azul']], ...]
     */
    protected function collectPropValues(array $productRow, array $variantRows): array
    {
        $propData = [];

        foreach (array_merge([$productRow], $variantRows) as $csvRow) {
            foreach ($this->propCols() as $nameCol => $valueCol) {
                $propName = trim($csvRow[$nameCol] ?? '');
                $propVal  = trim($csvRow[$valueCol] ?? '');

                if ($propName === '' || $propVal === '') {
                    continue;
                }

                $code = Str::slug($propName, '_');

                if (! isset($propData[$code])) {
                    $propData[$code] = ['name' => $propName, 'values' => []];
                }

                if (! in_array($propVal, $propData[$code]['values'], true)) {
                    $propData[$code]['values'][] = $propVal;
                }
            }
        }

        return $propData;
    }

    /**
     * Find or create a select + is_configurable attribute by code.
     */
    protected function resolveSelectAttribute(string $code, string $humanName): \Webkul\Attribute\Models\Attribute
    {
        $attr = $this->attributeRepository->findOneByField('code', $code);

        if ($attr) {
            return $attr;
        }

        return $this->attributeRepository->create([
            'code'                => $code,
            'admin_name'          => $humanName,
            'type'                => 'select',
            'is_required'         => 0,
            'is_unique'           => 0,
            'is_filterable'       => 1,
            'is_configurable'     => 1,
            'is_visible_on_front' => 1,
            'is_user_defined'     => 1,
            'position'            => 0,
            'value_per_channel'   => 0,
            'value_per_locale'    => 0,
        ]);
    }

    /**
     * Find or create an option (by admin_name) for the given attribute.
     */
    protected function resolveAttributeOption(
        \Webkul\Attribute\Models\Attribute $attr,
        string $value
    ): AttributeOption {
        $option = AttributeOption::where('attribute_id', $attr->id)
            ->where('admin_name', $value)
            ->first();

        if ($option) {
            return $option;
        }

        return $this->attributeOptionRepository->create([
            'attribute_id' => $attr->id,
            'admin_name'   => $value,
            'sort_order'   => 0,
        ]);
    }

    /**
     * After the configurable product is created (and Bagisto auto-generates
     * permutation variants), update each variant with the real price / stock
     * from the matching CSV row.
     */
    protected function syncVariantData(
        $product,
        array $productRow,
        array $variantRows,
        array $propData,
        array $optIdMap
    ): void {
        $product->load('variants');

        if ($product->variants->isEmpty()) {
            return;
        }

        // Build a lookup: serialised option-ID set → CSV row
        // e.g. "color:1|talle:10" => $csvRow
        $csvLookup = [];

        foreach (array_merge([$productRow], $variantRows) as $csvRow) {
            $parts = [];

            foreach ($propData as $code => $info) {
                foreach ($this->propCols() as $nameCol => $valueCol) {
                    $name = trim($csvRow[$nameCol] ?? '');
                    $val  = trim($csvRow[$valueCol] ?? '');

                    if (Str::slug($name, '_') === $code && $val !== '') {
                        $optId = $optIdMap[$code.':'.$val] ?? null;

                        if ($optId !== null) {
                            $parts[$code] = $optId;
                        }

                        break;
                    }
                }
            }

            if (! empty($parts)) {
                ksort($parts);
                $csvLookup[serialize($parts)] = $csvRow;
            }
        }

        $variantsUpdate = [];

        foreach ($product->variants as $variant) {
            // Reconstruct this variant's attr_code => optId fingerprint
            $fingerprint = [];

            foreach (array_keys($propData) as $code) {
                $av = $variant->attribute_values
                    ->first(fn ($v) => $v->attribute->code === $code);

                if ($av && $av->integer_value !== null) {
                    $fingerprint[$code] = $av->integer_value;
                }
            }

            ksort($fingerprint);
            $key      = serialize($fingerprint);
            $csvRow   = $csvLookup[$key] ?? null;

            if (! $csvRow) {
                continue;
            }

            $vData = [
                'sku'         => $this->resolveSku($csvRow) ?: $variant->sku,
                'name'        => trim($csvRow[self::COL['name']]) ?: $variant->sku,
                'price'       => $this->parsePrice($csvRow[self::COL['price']]) ?? 0,
                'weight'      => (float) str_replace(',', '.', $csvRow[self::COL['weight']]),
                'status'      => 1,
                'inventories' => [$this->defaultInventorySourceId => (int) ($csvRow[self::COL['stock']] ?: 0)],
            ];

            // Add attr code → option ID so Bagisto updates the attribute values
            foreach ($fingerprint as $code => $optId) {
                $vData[$code] = $optId;
            }

            $variantsUpdate[$variant->id] = $vData;
        }

        if (! empty($variantsUpdate)) {
            $this->productRepository->update(['variants' => $variantsUpdate], $product->id);
        }
    }

    protected function resolveSku(array $row): string
    {
        $sku = trim($row[self::COL['sku']] ?? '');

        return $sku !== '' ? $sku : trim($row[self::COL['url_key']] ?? Str::random(8));
    }

    /**
     * Parse a TiendaNube price string: "503,000.00" → 503000.00
     */
    protected function parsePrice(string|null $value): ?float
    {
        if ($value === null || trim($value) === '' || trim($value) === '0.00') {
            return null;
        }

        // Remove thousands separator (comma in TiendaNube format)
        return (float) str_replace(',', '', trim($value));
    }

    protected function makeShortDescription(string $html, string $fallback): string
    {
        $text = strip_tags(html_entity_decode($html));
        $text = preg_replace('/\s+/', ' ', trim($text));

        return $text !== '' ? mb_substr($text, 0, 250) : $fallback;
    }

    /**
     * Generate a unique url_key by appending a suffix if needed.
     */
    protected function uniqueUrlKey(string $base): string
    {
        $slug    = Str::slug($base);
        $attempt = $slug ?: 'producto';
        $i       = 1;

        while ($this->productRepository->findBySlug($attempt) !== null) {
            $attempt = "{$slug}-{$i}";
            $i++;
        }

        return $attempt;
    }

    /**
     * Generate a unique category slug.
     */
    protected function uniqueSlug(string $base): string
    {
        $slug    = $base ?: 'categoria';
        $attempt = $slug;
        $i       = 1;

        while (\Webkul\Category\Models\CategoryTranslation::where('slug', $attempt)->exists()) {
            $attempt = "{$slug}-{$i}";
            $i++;
        }

        return $attempt;
    }
}
