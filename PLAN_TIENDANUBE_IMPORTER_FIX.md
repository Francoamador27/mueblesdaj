# Plan de diagnóstico y corrección — Importador TiendaNube

**Síntoma reportado:** Al hacer click en "Continuar" (después de subir un archivo CSV), no pasa nada visible.

---

## Diagnóstico: ¿Por qué "no pasa nada"?

### Causa principal (alta probabilidad) — Errores silenciosos invisibles

El botón SÍ ejecuta el código JavaScript. Los errores sí ocurren. El problema es que los mensajes de error se muestran en un `<span>` con clases `text-gray-400 text-sm` — texto muy claro, casi invisible sobre fondo blanco.

**Archivo:** [index.blade.php:191](packages/Webkul/Admin/src/Resources/views/catalog/tiendanube-import/index.blade.php#L191)
```html
<span class="text-sm text-gray-400" id="upload-status"></span>
```

Todos los estados (procesando, error, éxito) usan este mismo span con el mismo color gris tenue.

---

## Bugs identificados (por orden de probabilidad)

### Bug 1 — MIME type rechazado en Windows (CRÍTICO)

**Archivo:** [TiendaNubeCsvImportController.php:33](packages/Webkul/Admin/src/Http/Controllers/Catalog/TiendaNubeCsvImportController.php#L33)

```php
$request->validate([
    'csv_file' => 'required|file|mimes:csv,txt|max:20480',
]);
```

En Windows, cuando Excel está instalado, el browser envía los archivos `.csv` con MIME type `application/vnd.ms-excel` en lugar de `text/csv`. La validación `mimes:csv,txt` rechaza esto con un error **422**.

El error aparece en el span gris tenue → el usuario ve "nada".

**Fix:**
```php
$request->validate([
    'csv_file' => 'required|file|mimes:csv,txt,xls|max:20480',
]);
```
O mejor aún, validar solo por extensión:
```php
$request->validate([
    'csv_file' => 'required|file|max:20480',
]);
// Verificar manualmente la extensión:
$ext = strtolower($request->file('csv_file')->getClientOriginalExtension());
if (!in_array($ext, ['csv', 'txt'])) {
    return response()->json(['error' => 'El archivo debe ser CSV.'], 422);
}
```

---

### Bug 2 — Mensajes de error invisibles (CRÍTICO - UX)

**Archivo:** [index.blade.php:191](packages/Webkul/Admin/src/Resources/views/catalog/tiendanube-import/index.blade.php#L191)

El `#upload-status` usa `text-gray-400` para TODOS los estados: procesando, éxito y errores.

**Fix:** Cambiar el color del span dinámicamente en el JS según el estado:

```js
// En el catch de errores:
statusEl.className = 'text-sm text-red-600 font-medium';
statusEl.textContent = '❌ ' + mensaje;

// Durante procesamiento:
statusEl.className = 'text-sm text-gray-500';
statusEl.textContent = 'Procesando…';
```

O usar un `<div>` separado visible con estilo de alerta para los errores.

---

### Bug 3 — Respuesta 419 (CSRF expirado) devuelve HTML, no JSON

**Archivos:** [index.blade.php:306-313](packages/Webkul/Admin/src/Resources/views/catalog/tiendanube-import/index.blade.php#L306)

Si la sesión expira o el token CSRF es inválido, Laravel devuelve un redirect 302 o una página HTML de error 419. El JS detecta que no es JSON y muestra `'❌ Error del servidor (ver consola)'` en el span gris invisible.

**Fix en JS:** Detectar específicamente el status 419:
```js
if (res.status === 419) {
    statusEl.className = 'text-sm text-red-600 font-medium';
    statusEl.textContent = '❌ Sesión expirada. Recargá la página (F5) e intentá de nuevo.';
    btnPreview.disabled = false;
    return;
}
```

---

### Bug 4 — Falta verificación de rutas cacheadas

Si las rutas de Laravel están cacheadas y el caché no incluye las rutas de TiendaNube, el POST devuelve 404 (HTML). El JS lo muestra como "Error del servidor" en el span invisible.

**Verificar:**
```bash
php artisan route:list | grep tiendanube
```
Si no aparecen → limpiar caché:
```bash
php artisan route:clear
php artisan cache:clear
```

---

### Bug 5 — `parseGroups()` usa separador `;` hardcodeado

**Archivo:** [TiendaNubeCsvImporter.php:188](packages/Webkul/Admin/src/Services/TiendaNubeCsvImporter.php#L188)

```php
fgetcsv($handle, 0, ';');
```

TiendaNube exporta CSV con separador `;` (punto y coma). Esto es correcto para la exportación estándar de TiendaNube en formato latinoamericano. Sin embargo, si el archivo fue abierto y guardado con Excel puede cambiar a `,`. Este bug causaría que `preview()` devuelva 0 productos (pero no fallaría — devuelve JSON vacío).

**Fix recomendado:** Auto-detectar separador en la primera línea.

---

### Bug 6 — Error silencioso si el constructor de `TiendaNubeCsvImporter` falla

**Archivo:** [TiendaNubeCsvImporter.php:68](packages/Webkul/Admin/src/Services/TiendaNubeCsvImporter.php#L68)

```php
$this->defaultFamilyId = (int) $this->familyRepository->findOneByField('code', 'default')?->id ?? 1;
```

Si la familia de atributos "default" no existe en la DB, esto silenciosamente usa `id = 1`. Si ese ID tampoco existe, el import falla con un error de FK en la DB (lanzado durante el import, no en el preview).

---

## Plan de correcciones

### Paso 1 — Diagnóstico rápido (antes de tocar código)

1. **Abrir DevTools del browser (F12)**
2. Ir a la pestaña **Network** (Red)
3. Subir un archivo CSV y hacer click en "Continuar"
4. Verificar qué petición aparece:
   - ¿Aparece POST a `/admin/catalog/tiendanube-import/preview`?
   - ¿Cuál es el status code? (200, 422, 419, 404, 500)
   - ¿Cuál es el response body?
5. Ir a **Console** y buscar errores `[TN]`
6. Revisar `storage/logs/laravel.log` para logs del controller

---

### Paso 2 — Fix inmediato: hacer visible los errores

**Archivo:** [index.blade.php](packages/Webkul/Admin/src/Resources/views/catalog/tiendanube-import/index.blade.php)

Cambiar el span de estado por un div más visible y colorear los estados:

```html
{{-- Reemplazar línea 191 --}}
<div id="upload-status" class="mt-2 text-sm"></div>
```

En el JS, usar clases según el estado:
- Error: `text-red-600 font-medium`
- Procesando: `text-blue-600`  
- Nombre de archivo: `text-gray-600`

---

### Paso 3 — Fix de validación MIME (Windows)

**Archivo:** [TiendaNubeCsvImportController.php:32-34](packages/Webkul/Admin/src/Http/Controllers/Catalog/TiendaNubeCsvImportController.php#L32)

Ampliar los tipos MIME aceptados:

```php
$request->validate([
    'csv_file' => 'required|file|mimes:csv,txt,xls|max:20480',
]);
```

---

### Paso 4 — Agregar manejo de CSRF expirado

**Archivo:** [index.blade.php](packages/Webkul/Admin/src/Resources/views/catalog/tiendanube-import/index.blade.php)

Agregar antes del check de `contentType`:

```js
if (res.status === 419) {
    statusEl.className = 'text-sm text-red-600 font-medium mt-2';
    statusEl.textContent = '❌ Sesión expirada. Recargá la página (F5) e intentá de nuevo.';
    btnPreview.disabled = false;
    return;
}
```

---

### Paso 5 — Auto-detectar separador CSV

**Archivo:** [TiendaNubeCsvImporter.php:177](packages/Webkul/Admin/src/Services/TiendaNubeCsvImporter.php#L177)

```php
protected function detectSeparator(string $filePath): string
{
    $handle = fopen($filePath, 'r');
    $line = fgets($handle);
    fclose($handle);
    
    $semicolons = substr_count($line, ';');
    $commas = substr_count($line, ',');
    
    return $semicolons >= $commas ? ';' : ',';
}
```

Y usar `$sep = $this->detectSeparator($filePath)` en `parseGroups()`.

---

## Archivos a modificar

| Archivo | Cambio |
|---|---|
| [TiendaNubeCsvImportController.php](packages/Webkul/Admin/src/Http/Controllers/Catalog/TiendaNubeCsvImportController.php) | Ampliar validación MIME |
| [index.blade.php](packages/Webkul/Admin/src/Resources/views/catalog/tiendanube-import/index.blade.php) | Fix mensajes visibles + manejo 419 |
| [TiendaNubeCsvImporter.php](packages/Webkul/Admin/src/Services/TiendaNubeCsvImporter.php) | Auto-detectar separador CSV |

---

## Resumen ejecutivo

El botón "Continuar" **SÍ ejecuta el fetch**. Lo más probable es que el servidor devuelva un error (422 por MIME type en Windows, o 419 por CSRF expirado), pero el mensaje de error aparece en un `<span>` con color `text-gray-400` — prácticamente invisible. El usuario interpreta esto como "no pasa nada".

**Fix prioritario:** Paso 2 (mensajes visibles) + Paso 3 (MIME types).

Abrir el browser DevTools → Network antes de hacer click confirmará cuál de los errores es el activo.
