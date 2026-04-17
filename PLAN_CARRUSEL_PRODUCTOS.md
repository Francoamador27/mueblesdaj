# Plan — Carrusel de Productos por Categoría

**Fecha:** 2026-04-15  
**Estado:** Listo para implementar

---

## Diagnóstico: qué ya existe vs. qué falta

### ✅ Ya existe (no hay que crear desde cero)

| Qué | Dónde |
|-----|-------|
| Tipo `product_carousel` en el modelo | [ThemeCustomization.php:43](packages/Webkul/Theme/src/Models/ThemeCustomization.php#L43) |
| Validación en el controller admin | [ThemeController.php:59,97](packages/Webkul/Admin/src/Http/Controllers/Settings/ThemeController.php#L59) |
| Formulario admin (Vue) para crear/editar | [edit/product-carousel.blade.php](packages/Webkul/Admin/src/Resources/views/settings/themes/edit/product-carousel.blade.php) |
| Renderizado en la home con estilo DAJ | [home/index.blade.php:413-422](packages/Webkul/Shop/src/Resources/views/home/index.blade.php#L413) |
| Componente Vue del carrusel | [components/products/carousel.blade.php](packages/Webkul/Shop/src/Resources/views/components/products/carousel.blade.php) |
| Rutas admin CRUD | [settings-routes.php](packages/Webkul/Admin/src/Routes/settings-routes.php) |

### ❌ Problemas / lo que falta

1. **El formulario admin no muestra el campo "Categoría"** de forma clara — solo tiene filtros genéricos; hay que verificar que el campo `category_id` funciona correctamente en el filtro.
2. **No hay feedback visual** en el admin cuando se selecciona categoría (se muestra por ID, no por nombre).
3. **El componente shop `carousel.blade.php` ya usa estilos DAJ** pero no tiene separación visual entre carruseles (título con color de acento, fondo alternado, etc.).
4. **No hay forma de pre-visualizar** el carrusel en el admin antes de publicarlo.

---

## Estructura de datos (cómo funciona)

Cada carrusel es un registro en `theme_customizations`:

```
theme_customizations
├── id
├── type        → "product_carousel"
├── name        → "Televisores destacados"   (nombre interno en admin)
├── sort_order  → 1, 2, 3...                 (posición en la home)
├── status      → 1 (visible) / 0 (oculto)
└── channel_id  → ID del canal

theme_customization_translations
└── options (JSON) → {
      "title": "Smart TVs",          ← título visible en la tienda
      "filters": {
        "sort":        "newest",
        "limit":       "8",
        "featured":    "1",
        "category_id": "5"           ← filtra por categoría
      }
    }
```

---

## Pasos de implementación

### Paso 1 — Verificar que el admin funciona (sin código)

Ir a **Admin → Configuración → Temas → Crear**:
1. Tipo: `Product Carousel`
2. Nombre: "Televisores"
3. Sort order: 1
4. Channel: default
5. Status: activo
6. En el formulario del carrusel: poner título + filtro `category_id` con el ID de una categoría

**Si funciona** → ir al Paso 3 (estilos).  
**Si no funciona** → el formulario admin necesita fix (Paso 2).

---

### Paso 2 — Fix del formulario admin (si hace falta)

**Archivo:** [edit/product-carousel.blade.php](packages/Webkul/Admin/src/Resources/views/settings/themes/edit/product-carousel.blade.php)

El formulario Vue `v-product-carousel` envía los filtros como:
```
es[options][title]         → "Smart TVs"
es[options][filters][sort] → "newest"
es[options][filters][limit]→ "8"
es[options][filters][category_id] → "5"
```

**Problema detectado:** el campo `category_id` es un input de texto libre (se escribe el ID a mano). Mejora recomendada: reemplazarlo por un `<select>` que cargue las categorías desde la API.

**Fix:** En el Vue component del admin, añadir un `mounted()` que cargue `/api/admin/categories` y popule un dropdown en lugar del input libre.

---

### Paso 3 — Mejoras visuales en la tienda (estilos DAJ)

**Archivo:** [components/products/carousel.blade.php](packages/Webkul/Shop/src/Resources/views/components/products/carousel.blade.php)

El carrusel ya usa clases DAJ. Agregar:

```css
/* Fondo alternado entre carruseles consecutivos */
.daj-carousel-section:nth-child(even) {
    background: #fafafa;
    padding: 40px 0;
}

/* Badge de categoría arriba del título */
.daj-carousel-category-badge {
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: #fd5a00;
    margin-bottom: 6px;
}
```

---

### Paso 4 — Selector de categoría en el admin (UX)

**Archivo:** [edit/product-carousel.blade.php](packages/Webkul/Admin/src/Resources/views/settings/themes/edit/product-carousel.blade.php)

En el método `mounted()` del Vue component `v-product-carousel`, cargar las categorías:

```js
mounted() {
    this.$axios.get('/{{ $currentLocale->code }}/admin/api/categories')
        .then(r => { this.categories = r.data.data; });
},
```

Y reemplazar el input de `category_id` por:

```html
<select v-model="filters.category_id" class="...">
    <option value="">— Todas las categorías —</option>
    <option v-for="cat in categories" :value="cat.id">
        {{ cat.name }}
    </option>
</select>
```

---

### Paso 5 — Wrapper con clase DAJ en la home

**Archivo:** [home/index.blade.php:413](packages/Webkul/Shop/src/Resources/views/home/index.blade.php#L413)

```blade
@case ($customization::PRODUCT_CAROUSEL)
    <section
        class="daj-animate daj-carousel-section"
        data-carousel-name="{{ $customization->name }}"
    >
        <x-shop::products.carousel
            :title="$data['title'] ?? ''"
            :src="route('shop.api.products.index', $data['filters'] ?? [])"
            :navigation-link="route('shop.search.index', $data['filters'] ?? [])"
            aria-label="{{ $data['title'] ?? '' }}"
        />
    </section>
    @break
```

---

## Uso en el admin (flujo completo)

```
Admin → Configuración → Temas → + Crear tema
    Tipo:        Product Carousel
    Nombre:      "Carrusel Televisores"     ← solo visible en admin
    Sort order:  2                          ← posición en la home (1=arriba, 5=abajo)
    Channel:     default
    Estado:      Activo
    
    → [Formulario del carrusel]
    Título tienda: "Smart TVs"              ← texto visible en la home
    Categoría:     TV, AUDIO Y TECNOLOGÍA   ← dropdown
    Ordenar por:   Más nuevos
    Límite:        8
```

Para crear **otro** carrusel de otra categoría: repetir con `sort_order` diferente.

---

## Archivos a modificar

| Archivo | Cambio | Prioridad |
|---------|--------|-----------|
| [edit/product-carousel.blade.php](packages/Webkul/Admin/src/Resources/views/settings/themes/edit/product-carousel.blade.php) | Dropdown de categorías en lugar de input libre | Alta |
| [home/index.blade.php](packages/Webkul/Shop/src/Resources/views/home/index.blade.php) | Wrapper `<section>` con clase DAJ | Media |
| [components/products/carousel.blade.php](packages/Webkul/Shop/src/Resources/views/components/products/carousel.blade.php) | Fondo alternado, badge de categoría | Baja |

---

## Lo que NO hay que hacer

- ❌ No crear un tipo nuevo `carrusel_productos` — `product_carousel` ya hace exactamente lo mismo
- ❌ No modificar migraciones — la tabla ya tiene todas las columnas necesarias
- ❌ No crear rutas nuevas — el CRUD admin ya existe
- ❌ No crear un controller nuevo — `ThemeController` ya maneja todo

---

## Resultado final esperado

```
HOME PAGE
─────────────────────────────
[Promo ticker]
[Header]
─────────────────────────────
[Image carousel / banner]          sort_order: 1
─────────────────────────────
⬛ Smart TVs              [Ver todos →]
 [TV1] [TV2] [TV3] [TV4]           sort_order: 2   category_id: TV

⬛ Electrodomésticos       [Ver todos →]
 [LAV] [HEL] [LAV] [MIC]           sort_order: 3   category_id: ELECTRO

⬛ Muebles y Sommiers      [Ver todos →]
 [SOF] [SOM] [SIL] [MES]           sort_order: 4   category_id: MUEBLES
─────────────────────────────
[Footer]
```

Cada sección se puede activar/desactivar, reordenar cambiando `sort_order`, o editar la categoría desde Admin → Configuración → Temas sin tocar código.
