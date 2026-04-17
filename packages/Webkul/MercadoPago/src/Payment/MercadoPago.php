<?php

namespace ProyectosWebsite\MercadoPago\Payment;

use Illuminate\Support\Facades\Log;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\MercadoPagoConfig;
use Webkul\Payment\Payment\Payment;

class MercadoPago extends Payment
{
    /**
     * Código del método de pago — debe coincidir con la clave en payment-methods.php.
     */
    protected string $code = 'mercadopago';

    /**
     * Retorna la URL del logo que Bagisto muestra en el checkout.
     */
    public function getImage(): string
    {
        return asset('vendor/mercadopago/images/mercadopago-logo.png');
    }

    /**
     * Retorna la URL de redirect que Bagisto usa para iniciar el pago.
     * Bagisto redirige aquí cuando el usuario confirma el pedido.
     */
    public function getRedirectUrl(): string
    {
        return route('mercadopago.redirect');
    }

    /**
     * Configura el SDK de MercadoPago con las credenciales correctas
     * según el modo activo (sandbox o producción).
     */
    public function configureSdk(): void
    {
        MercadoPagoConfig::setAccessToken($this->getAccessToken());

        MercadoPagoConfig::setRuntimeEnviroment(
            $this->isSandbox()
                ? MercadoPagoConfig::LOCAL
                : MercadoPagoConfig::SERVER
        );
    }

    /**
     * Crea una preferencia de Checkout Pro en MercadoPago
     * y retorna la URL del checkout (init_point).
     *
     * @throws \Exception Si la creación de la preferencia falla.
     */
    public function createPreference(): string
    {
        $this->configureSdk();

        $cart = $this->getCart();

        $items = [];

        foreach ($cart->items as $item) {
            $qty   = (int) ($item->qty ?? $item->quantity ?? 1);
            $price = round((float) $item->price, 2);

            $items[] = [
                'id'          => (string) $item->product_id,
                'title'       => mb_substr($item->name, 0, 256),
                'quantity'    => max(1, $qty),
                'unit_price'  => $price > 0 ? $price : 0.01,
                'currency_id' => $cart->cart_currency_code,
            ];
        }

        // Agregar envío como ítem si corresponde
        if ($cart->selected_shipping_rate && $cart->selected_shipping_rate->price > 0) {
            $items[] = [
                'id'          => 'shipping',
                'title'       => 'Envío — '.$cart->selected_shipping_rate->carrier_title,
                'quantity'    => 1,
                'unit_price'  => (float) $cart->selected_shipping_rate->price,
                'currency_id' => $cart->cart_currency_code,
            ];
        }

        $preferenceData = [
            'items'              => $items,
            'payer'              => [
                'email' => $cart->customer_email,
                'name'  => $cart->customer_first_name,
            ],
            'back_urls'          => [
                'success' => route('mercadopago.success'),
                'pending' => route('mercadopago.pending'),
                'failure' => route('mercadopago.failure'),
            ],
            'auto_return'        => 'approved',
            'notification_url'   => route('mercadopago.webhook'),
            'external_reference' => (string) $cart->id,
            'statement_descriptor' => config('app.name'),
        ];

        Log::info('[MercadoPago] Enviando preferencia', [
            'sandbox'   => $this->isSandbox(),
            'cart_id'   => $cart->id,
            'items'     => $preferenceData['items'],
            'payer'     => $preferenceData['payer'],
        ]);

        $client     = new PreferenceClient();
        $preference = $client->create($preferenceData);

        return $this->isSandbox()
            ? $preference->sandbox_init_point
            : $preference->init_point;
    }

    /**
     * Indica si el modo sandbox está activo.
     */
    public function isSandbox(): bool
    {
        return (bool) $this->getConfigData('sandbox');
    }

    /**
     * Retorna el Access Token correcto según el modo activo.
     */
    public function getAccessToken(): string
    {
        return $this->isSandbox()
            ? (string) $this->getConfigData('sandbox_access_token')
            : (string) $this->getConfigData('access_token');
    }

    /**
     * Retorna el Public Key correcto según el modo activo.
     */
    public function getPublicKey(): string
    {
        return $this->isSandbox()
            ? (string) $this->getConfigData('sandbox_public_key')
            : (string) $this->getConfigData('public_key');
    }
}
