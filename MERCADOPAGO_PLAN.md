# Plan: Integración MercadoPago para Bagisto v2.4.1
## Identidad del paquete

| Campo             | Valor                                                          |
|-------------------|----------------------------------------------------------------|
| **Composer**      | `mercadopago-proyectoswebsite/bagisto-mercadopago`             |
| **GitHub**        | `github.com/mercadopago-proyectoswebsite/bagisto-mercadopago`  |
| **Packagist**     | `packagist.org/packages/mercadopago-proyectoswebsite/bagisto-mercadopago` |
| **PHP Namespace** | `ProyectosWebsite\MercadoPago\`                                |
| **Versión inicial** | `v1.0.0`                                                     |
| **Licencia**      | MIT                                                            |

## Resumen

Crear un paquete de método de pago para Bagisto usando el SDK oficial de MercadoPago
(`mercadopago/dx-php`), siguiendo exactamente la arquitectura de paquetes de Bagisto v2.

**Tipo de integración elegida: Checkout Pro (redirect)**
- MP maneja toda la página de pago (PCI-compliant por defecto)
- Soporta todos los medios de pago de MercadoPago: tarjetas, efectivo, transferencia
- Flujo probado y oficial de MP — mínimo riesgo de errores
- Webhooks con verificación de firma (X-Signature) para seguridad real

---

## Estructura de archivos

```
packages/Webkul/MercadoPago/          ← directorio local de desarrollo
├── composer.json                      ← define el paquete distribuible
├── LICENSE
├── README.md                          ← instrucciones de instalación públicas
├── CHANGELOG.md
└── src/
    ├── Config/
    │   ├── payment-methods.php        # Registro del método en Bagisto
    │   └── system.php                 # Campos de config en el panel admin
    ├── Http/
    │   ├── Controllers/
    │   │   └── MercadoPagoController.php  # Redirect, success, failure, webhook
    │   └── routes.php                 # Rutas del paquete
    ├── Payment/
    │   └── MercadoPago.php            # Clase principal (extiende Payment)
    ├── Providers/
    │   └── MercadoPagoServiceProvider.php
    └── Resources/
        ├── lang/
        │   └── es/
        │       └── app.php            # Traducciones en español
        └── views/
            └── redirect.blade.php     # Pantalla de "redirigiendo a MercadoPago..."
```

---

## Flujo de pago

```
[Checkout Bagisto]
      │
      ▼
[Usuario elige MercadoPago]
      │
      ▼
[GET /mercadopago/redirect]  ← MercadoPagoController::redirect()
      │
      ▼  SDK: PreferenceClient::create()
[MP API devuelve init_point URL]
      │
      ▼
[Redirect → mercadopago.com/checkout]
      │
      ├── Pago aprobado ──────► [GET /mercadopago/success?payment_id=X&status=approved]
      │                               │
      │                               ▼ SDK: PaymentClient::get($payment_id)
      │                         [Verificar estado = "approved"]
      │                               │
      │                               ▼
      │                         [Crear orden Bagisto]
      │                         [Desactivar carrito]
      │                         [Redirect → shop.checkout.onepage.success]
      │
      ├── Pago pendiente ─────► [GET /mercadopago/pending]
      │                         [Flash mensaje "pago pendiente"]
      │                         [Redirect → shop.checkout.cart.index]
      │
      └── Pago fallido ───────► [GET /mercadopago/failure]
                                [Flash mensaje de error]
                                [Redirect → shop.checkout.cart.index]

[POST /mercadopago/webhook] ← MercadoPago notifica cambios de estado
      │  (sin CSRF, con verificación X-Signature)
      │
      ▼
[Verificar firma HMAC-SHA256]
      │
      ▼
[SDK: PaymentClient::get($id)]
      │
      ▼
[Actualizar estado de orden Bagisto]
```

---

## Archivos y su contenido

### 1. `composer.json` del paquete

```json
{
    "name": "mercadopago-proyectoswebsite/bagisto-mercadopago",
    "description": "MercadoPago Checkout Pro payment method for Bagisto v2.x",
    "type": "library",
    "license": "MIT",
    "require": {
        "php": "^8.2",
        "mercadopago/dx-php": "^3.0"
    },
    "autoload": {
        "psr-4": {
            "ProyectosWebsite\\MercadoPago\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "ProyectosWebsite\\MercadoPago\\Providers\\MercadoPagoServiceProvider"
            ]
        }
    }
}
```

La clave `extra.laravel.providers` activa el **auto-discovery**: el ServiceProvider
se registra automáticamente al hacer `composer require`, sin tocar ningún archivo.

### 2. `Config/payment-methods.php`

Registra el método en el array global `payment_methods` de Bagisto:

```php
'mercadopago' => [
    'code'        => 'mercadopago',
    'title'       => 'MercadoPago',
    'description' => 'Pagá con tarjeta, efectivo o transferencia',
    'class'       => ProyectosWebsite\MercadoPago\Payment\MercadoPago::class,
    'active'      => true,
    'sort'        => 3,
]
```

### 3. `Config/system.php`

Campos en el panel admin (Configuración → Ventas → Métodos de Pago → MercadoPago):

| Campo            | Tipo     | Descripción                              |
|------------------|----------|------------------------------------------|
| `active`         | boolean  | Activar/desactivar método                |
| `title`          | text     | Título visible al cliente                |
| `description`    | textarea | Descripción visible al cliente           |
| `access_token`   | password | Access Token de MP (producción)          |
| `public_key`     | password | Public Key de MP (producción)            |
| `sandbox`        | boolean  | Modo sandbox/testing                     |
| `sandbox_access_token` | password | Access Token sandbox               |
| `sandbox_public_key`   | password | Public Key sandbox                 |
| `webhook_secret` | password | Secret para verificar firma de webhooks  |
| `sort`           | text     | Orden de aparición en el checkout        |

### 4. `Payment/MercadoPago.php`

Extiende `Webkul\Payment\Payment\Payment`. Métodos:

```php
namespace ProyectosWebsite\MercadoPago\Payment;

class MercadoPago extends Payment
{
    protected $code = 'mercadopago';

    // Retorna la ruta de redirect (Bagisto lo usa para iniciar el pago)
    public function getRedirectUrl(): string

    // Configura el SDK con las credenciales correctas según sandbox/producción
    public function configureSdk(): void

    // Crea la preferencia de MP y retorna la URL de checkout
    public function createPreference(): string

    // Helpers internos
    protected function isSandbox(): bool
    protected function getAccessToken(): string
}
```

**`getRedirectUrl()`** retorna `route('mercadopago.redirect')`.

**`createPreference()`** usa el cart actual para construir:
- `items[]` — productos del carrito
- `payer` — email del cliente
- `back_urls` — success, pending, failure
- `auto_return` — `'approved'`
- `notification_url` — webhook URL
- `external_reference` — `$cart->id`

### 5. `Http/Controllers/MercadoPagoController.php`

```php
class MercadoPagoController extends Controller
{
    // GET /mercadopago/redirect
    // Crea la preferencia MP y redirige al init_point
    public function redirect(): RedirectResponse

    // GET /mercadopago/success?collection_id=X&payment_id=X&status=approved
    // Verifica el pago con el SDK y crea la orden Bagisto
    public function success(Request $request): RedirectResponse

    // GET /mercadopago/pending
    // Flash de "pago pendiente", redirect al carrito
    public function pending(): RedirectResponse

    // GET /mercadopago/failure
    // Flash de error, redirect al carrito
    public function failure(): RedirectResponse

    // POST /mercadopago/webhook  (sin CSRF)
    // Verifica X-Signature, actualiza estado de la orden
    public function webhook(Request $request): Response
}
```

**Verificación en `success()`**:
No confiar en el query string — siempre llamar al SDK para verificar el estado:
```php
$payment = (new PaymentClient())->get($request->payment_id);
abort_if($payment->status !== 'approved', 422);
// recién ahí crear la orden
```

**Verificación de webhook**:
```
x-signature: ts=1234567890,v1=abc123hash
manifest = "id:{data.id};request-id:{x-request-id};ts:{ts};"
expected = HMAC-SHA256(manifest, webhook_secret)
```

### 6. `Http/routes.php`

```php
Route::group(['middleware' => ['web']], function () {
    Route::prefix('mercadopago')->group(function () {
        Route::get('/redirect',  [MercadoPagoController::class, 'redirect'])->name('mercadopago.redirect');
        Route::get('/success',   [MercadoPagoController::class, 'success'])->name('mercadopago.success');
        Route::get('/pending',   [MercadoPagoController::class, 'pending'])->name('mercadopago.pending');
        Route::get('/failure',   [MercadoPagoController::class, 'failure'])->name('mercadopago.failure');
    });
});

// Webhook: sin CSRF, con verificación propia de firma
Route::post('mercadopago/webhook', [MercadoPagoController::class, 'webhook'])
    ->withoutMiddleware(VerifyCsrfToken::class)
    ->name('mercadopago.webhook');
```

### 7. `Resources/views/redirect.blade.php`

Pantalla intermedia de "Redirigiendo a MercadoPago..." con spinner (opcional,
por si se necesita hacer un POST en lugar de redirect directo).

### 8. `Resources/lang/es/app.php`

Traducciones en español para todos los mensajes del método de pago.

### 9. `Providers/MercadoPagoServiceProvider.php`

```php
public function register(): void
{
    // Instala mercadopago/dx-php en vendor via composer.json del paquete
    $this->mergeConfigFrom('.../Config/payment-methods.php', 'payment_methods');
    $this->mergeConfigFrom('.../Config/system.php', 'core');
}

public function boot(): void
{
    $this->loadRoutesFrom('.../Http/routes.php');
    $this->loadTranslationsFrom('.../Resources/lang', 'mercadopago');
    $this->loadViewsFrom('.../Resources/views', 'mercadopago');
}
```

---

## Registro en Bagisto (raíz del proyecto)

### Durante desarrollo (path local)

`composer.json` raíz — carga el paquete desde la carpeta local:

```json
"repositories": [
    {
        "type": "path",
        "url": "packages/Webkul/MercadoPago"
    }
],
"require": {
    "mercadopago-proyectoswebsite/bagisto-mercadopago": "*"
}
```

### En producción / usuarios finales (desde Packagist)

El usuario solo ejecuta:

```bash
composer require mercadopago-proyectoswebsite/bagisto-mercadopago
php artisan optimize:clear
```

**No necesita** tocar `bootstrap/providers.php` gracias al auto-discovery.
Solo debe configurar las credenciales en el panel admin.

---

## Flujo de publicación del paquete

```
1. Desarrollar y probar en packages/ (dev local)
         │
         ▼
2. Crear repo en GitHub:
   github.com/mercadopago-proyectoswebsite/bagisto-mercadopago
         │
         ▼
3. Tag de versión: git tag v1.0.0 && git push --tags
         │
         ▼
4. Registrar en packagist.org (gratis)
   → "Submit" → pegar URL del repo de GitHub
   → Activar webhook de GitHub para auto-actualización
         │
         ▼
5. Cualquier usuario instala con:
   composer require mercadopago-proyectoswebsite/bagisto-mercadopago
```

---

## Seguridad implementada

| Riesgo                          | Solución                                                     |
|---------------------------------|--------------------------------------------------------------|
| Webhook falso (spoofing)        | Verificación HMAC-SHA256 con `webhook_secret` de MP          |
| Callback adulterado (success)   | Re-verificar pago via SDK antes de crear orden               |
| SSL desactivado                 | Nunca desactivar — el SDK de MP maneja TLS correctamente     |
| Credenciales expuestas en logs  | Sanitizar datos antes de cualquier `Log::*`                  |
| CSRF en webhook                 | Excluir de CSRF usando `withoutMiddleware(VerifyCsrfToken)`  |
| Doble procesamiento de orden    | Verificar si ya existe orden con ese `external_reference`    |

---

## Pasos de implementación (orden sugerido)

1. Crear estructura de directorios del paquete
2. Escribir `composer.json` del paquete y hacer `composer require`
3. Escribir `MercadoPagoServiceProvider` y registrarlo
4. Escribir `Config/payment-methods.php` y `Config/system.php`
5. Escribir la clase `Payment/MercadoPago.php`
6. Escribir `Http/routes.php`
7. Escribir `Http/Controllers/MercadoPagoController.php`
8. Escribir `Resources/views/redirect.blade.php`
9. Escribir `Resources/lang/es/app.php`
10. Correr `composer dump-autoload` y `php artisan optimize:clear`
11. Configurar credenciales en el panel admin
12. Testing con sandbox de MercadoPago

---

## Experiencia de instalación para el usuario final

```bash
# 1. Instalar el paquete
composer require mercadopago-proyectoswebsite/bagisto-mercadopago

# 2. Limpiar caché
php artisan optimize:clear

# 3. Ir al panel admin
# Admin → Configuración → Ventas → Métodos de Pago → MercadoPago
# → Activar → pegar Access Token y Public Key → Guardar

# Listo ✓
```

---

## Testing

### Credenciales sandbox
Obtenerse desde: https://www.mercadopago.com.ar/developers/panel/credentials
- Usar `TEST-` access tokens
- Tarjetas de prueba disponibles en la documentación de MP

### Checklist de pruebas
- [ ] El método aparece en el checkout
- [ ] Al confirmar pago, redirige a MP
- [ ] Pago aprobado → crea orden correctamente
- [ ] Pago pendiente → mensaje correcto, no crea orden
- [ ] Pago fallido → mensaje de error, no crea orden
- [ ] Webhook actualiza estado de orden
- [ ] Webhook falso (firma inválida) → rechazado con 400
- [ ] Double-submit → no crea orden duplicada
- [ ] Panel admin muestra todos los campos de configuración

---

## Dependencias

| Paquete                | Versión | Rol                              |
|------------------------|---------|----------------------------------|
| `mercadopago/dx-php`   | ^3.0    | SDK oficial de MercadoPago       |
| `webkul/payment`       | *       | Base Payment class de Bagisto    |
| PHP                    | ^8.2    | Requerido por el SDK de MP       |

> PHP 8.3 instalado ✓ — compatible con el SDK.

---

## Compatibilidad declarada

En el `composer.json` del paquete se declara la compatibilidad con Bagisto:

```json
"require": {
    "php": "^8.2",
    "mercadopago/dx-php": "^3.0"
},
"suggest": {
    "bagisto/bagisto": "^2.0"
}
```

Y en el `README.md` se documenta:

| Versión del paquete | Bagisto | PHP  |
|---------------------|---------|------|
| 1.x                 | 2.x     | 8.2+ |
