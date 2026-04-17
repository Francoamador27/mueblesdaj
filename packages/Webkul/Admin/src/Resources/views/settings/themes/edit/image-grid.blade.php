<v-image-grid :errors="errors">
    <x-admin::shimmer.settings.themes.image-carousel />
</v-image-grid>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-image-grid-template"
    >
        <div class="flex flex-1 flex-col gap-2 max-xl:flex-auto">
            <div class="box-shadow rounded bg-white p-4 dark:bg-gray-900">

                <!-- Header -->
                <div class="flex items-center justify-between gap-x-2.5">
                    <div class="flex flex-col gap-1">
                        <p class="text-base font-semibold text-gray-800 dark:text-white">
                            Grid de Imágenes
                        </p>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-300">
                            Añadí imágenes con enlace y título opcional. Elegí cuántas columnas mostrar.
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <!-- Columns selector -->
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-medium text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                Columnas:
                            </label>
                            <select
                                v-model="grid.columns"
                                class="rounded-md border px-3 py-1.5 text-sm text-gray-600 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                            >
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                            </select>
                        </div>

                        <!-- Add cell button -->
                        <div
                            class="secondary-button"
                            @click="create"
                        >
                            Agregar imagen
                        </div>
                    </div>
                </div>

                <!-- Hidden: columns config -->
                <input
                    type="hidden"
                    :name="'{{ $currentLocale->code }}[options][columns]'"
                    :value="grid.columns"
                />

                <!-- Hidden: deleted images -->
                <template v-for="(deleted, index) in deletedItems">
                    <input
                        type="hidden"
                        :name="'{{ $currentLocale->code }}[deleted_sliders]['+ index +'][image]'"
                        :value="deleted.image"
                    />
                </template>

                <!-- Items list -->
                <div
                    class="mt-4 grid gap-0"
                    v-if="grid.images && grid.images.length"
                >
                    <div
                        v-for="(image, index) in grid.images"
                        :key="index"
                    >
                        <!-- Hidden inputs per item -->
                        <input
                            type="file"
                            class="hidden"
                            :name="'{{ $currentLocale->code }}[options]['+ index +'][image]'"
                            :ref="'imageInput_' + index"
                        />
                        <input
                            type="hidden"
                            :name="'{{ $currentLocale->code }}[options]['+ index +'][title]'"
                            :value="image.title"
                        />
                        <input
                            type="hidden"
                            :name="'{{ $currentLocale->code }}[options]['+ index +'][link]'"
                            :value="image.link"
                        />
                        <input
                            type="hidden"
                            :name="'{{ $currentLocale->code }}[options]['+ index +'][image]'"
                            :value="image.image"
                        />

                        <!-- Row -->
                        <div
                            class="flex cursor-default items-center justify-between gap-2.5 py-4"
                            :class="{ 'border-b border-slate-300 dark:border-gray-800': index < grid.images.length - 1 }"
                        >
                            <!-- Thumbnail + info -->
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="image.image"
                                    :src="'{{ asset('/') }}' + image.image"
                                    class="h-14 w-20 rounded object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-14 w-20 items-center justify-center rounded bg-gray-100 dark:bg-gray-800"
                                >
                                    <span class="icon-image text-2xl text-gray-400"></span>
                                </div>

                                <div class="grid gap-0.5">
                                    <p class="text-sm text-gray-700 dark:text-gray-300">
                                        <span class="font-medium">Título:</span>
                                        @{{ image.title || '—' }}
                                    </p>
                                    <p class="text-sm text-gray-700 dark:text-gray-300">
                                        <span class="font-medium">Enlace:</span>
                                        <span class="text-blue-500">@{{ image.link || '—' }}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center gap-4">
                                <p
                                    class="cursor-pointer text-sm text-blue-600 transition-all hover:underline"
                                    @click="edit(image, index)"
                                >
                                    Editar
                                </p>
                                <p
                                    class="cursor-pointer text-sm text-red-600 transition-all hover:underline"
                                    @click="remove(index)"
                                >
                                    Eliminar
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty state -->
                <div
                    class="grid justify-center justify-items-center gap-3.5 px-2.5 py-10"
                    v-else
                >
                    <img
                        class="h-[120px] w-[120px] p-2 dark:mix-blend-exclusion dark:invert"
                        src="{{ bagisto_asset('images/empty-placeholders/default.svg') }}"
                        alt="Grid de imágenes"
                    >
                    <div class="flex flex-col items-center gap-1.5">
                        <p class="text-base font-semibold text-gray-400">
                            Sin imágenes
                        </p>
                        <p class="text-gray-400">
                            Hacé clic en "Agregar imagen" para comenzar.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Add / Edit Modal -->
            <x-admin::form v-slot="{ errors, handleSubmit }" as="div">
                <form
                    @submit.prevent="handleSubmit($event, saveItem)"
                    enctype="multipart/form-data"
                    ref="createItemForm"
                >
                    <x-admin::modal ref="addItemModal">
                        <!-- Modal Header -->
                        <x-slot:header>
                            <p class="text-lg font-bold text-gray-800 dark:text-white">
                                <template v-if="! isUpdating">Agregar imagen</template>
                                <template v-else>Editar imagen</template>
                            </p>
                        </x-slot>

                        <!-- Modal Content -->
                        <x-slot:content>
                            <!-- Title (optional) -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label>
                                    Título (opcional)
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    name="{{ $currentLocale->code }}[title]"
                                    v-model="selectedItem.title"
                                    placeholder="Ej: Smart TVs"
                                />
                            </x-admin::form.control-group>

                            <!-- Link -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label>
                                    Enlace
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    name="{{ $currentLocale->code }}[link]"
                                    v-model="selectedItem.link"
                                    placeholder="Ej: /categoria/televisores"
                                />
                            </x-admin::form.control-group>

                            <!-- Image upload -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    Imagen
                                </x-admin::form.control-group.label>

                                <div class="hidden">
                                    <x-admin::media.images
                                        ::key="'grid_image_hidden_' + mediaComponentKey"
                                        name="grid_image"
                                        ::uploaded-images='selectedItemMediaImages'
                                    />
                                </div>

                                <v-media-images
                                    :key="'grid_image_' + mediaComponentKey"
                                    name="grid_image"
                                    :uploaded-images='selectedItemMediaImages'
                                >
                                </v-media-images>

                                <x-admin::form.control-group.error control-name="grid_image" />
                            </x-admin::form.control-group>

                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Formatos: jpeg, jpg, png, webp. Se convierte a WebP automáticamente.
                            </p>
                        </x-slot>

                        <!-- Modal Footer -->
                        <x-slot:footer>
                            <button
                                type="button"
                                class="primary-button justify-center"
                                @click="handleSubmit($event, saveItem)"
                            >
                                Guardar
                            </button>
                        </x-slot>
                    </x-admin::modal>
                </form>
            </x-admin::form>
        </div>
    </script>

    <script type="module">
        app.component('v-image-grid', {
            template: '#v-image-grid-template',

            props: ['errors'],

            data() {
                return {
                    grid: @json($theme->translate($currentLocale->code)['options'] ?? null),

                    deletedItems: [],

                    selectedItem: {},

                    selectedItemMediaImages: [],

                    selectedItemOriginalImage: null,

                    mediaComponentKey: 0,

                    selectedItemIndex: null,

                    isUpdating: false,
                };
            },

            created() {
                if (! this.grid || typeof this.grid !== 'object') {
                    this.grid = { columns: '2', images: [] };
                }

                if (! this.grid.columns) {
                    this.grid.columns = '2';
                }

                if (! Array.isArray(this.grid.images)) {
                    this.grid.images = [];
                }
            },

            methods: {
                saveItem(_, { resetForm, setErrors }) {
                    const formData = new FormData(this.$refs.createItemForm);
                    const gridImage = formData.get("grid_image[]");
                    const hasUploadedImage = gridImage instanceof File && gridImage.name !== '';

                    try {
                        const itemData = {
                            title: formData.get("{{ $currentLocale->code }}[title]") || '',
                            link: formData.get("{{ $currentLocale->code }}[link]") || '',
                        };

                        if (! this.hasItemImage(formData, hasUploadedImage)) {
                            throw new Error('La imagen es obligatoria.');
                        }

                        const itemIndex = this.upsertItem(itemData);

                        if (hasUploadedImage) {
                            this.setFile(gridImage, itemIndex);
                            this.markItemImageForDeletion();
                        }

                        resetForm();
                        this.resetSelectedItem();
                        this.$refs.addItemModal.toggle();

                    } catch (error) {
                        setErrors({ grid_image: [error.message] });
                    }
                },

                upsertItem(itemData) {
                    if (this.isUpdating) {
                        this.grid.images[this.selectedItemIndex] = {
                            ...this.grid.images[this.selectedItemIndex],
                            ...itemData,
                        };
                        return this.selectedItemIndex;
                    }

                    this.grid.images.push(itemData);
                    return this.grid.images.length - 1;
                },

                markItemImageForDeletion() {
                    if (! this.isUpdating || ! this.selectedItemOriginalImage) {
                        return;
                    }
                    this.deletedItems.push({ image: this.selectedItemOriginalImage });
                },

                hasItemImage(formData, hasUploadedImage) {
                    if (hasUploadedImage) return true;

                    return Array.from(formData.keys()).some(key =>
                        key === 'grid_image[]' || key.startsWith('grid_image[')
                    );
                },

                setFile(file, index) {
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);

                    setTimeout(() => {
                        this.$refs['imageInput_' + index][0].files = dataTransfer.files;
                    }, 0);
                },

                remove(index) {
                    this.$emitter.emit('open-confirm-modal', {
                        agree: () => {
                            const item = this.grid.images[index];
                            if (! item) return;
                            if (item.image) {
                                this.deletedItems.push(item);
                            }
                            this.grid.images.splice(index, 1);
                        },
                    });
                },

                create() {
                    this.openItemModal();
                },

                edit(item, index) {
                    this.openItemModal(item, index);
                },

                openItemModal(item = null, index = null) {
                    this.resetSelectedItem();

                    if (item) {
                        this.isUpdating = true;
                        this.selectedItemIndex = index;
                        this.selectedItem = { ...item };
                        this.selectedItemOriginalImage = item.image;
                        this.selectedItemMediaImages = item.image
                            ? [{ id: `grid_image_${index}`, url: '{{ asset('/') }}' + item.image }]
                            : [];
                    }

                    this.mediaComponentKey++;
                    this.$refs.addItemModal.toggle();
                },

                resetSelectedItem() {
                    this.selectedItem = {};
                    this.selectedItemMediaImages = [];
                    this.selectedItemOriginalImage = null;
                    this.selectedItemIndex = null;
                    this.isUpdating = false;
                },
            },
        });
    </script>
@endPushOnce
