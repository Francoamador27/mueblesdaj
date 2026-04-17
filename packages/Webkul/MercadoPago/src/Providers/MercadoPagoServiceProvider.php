<?php

namespace ProyectosWebsite\MercadoPago\Providers;

use Illuminate\Support\ServiceProvider;

class MercadoPagoServiceProvider extends ServiceProvider
{
    /**
     * Register package services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/payment-methods.php',
            'payment_methods'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/system.php',
            'core'
        );
    }

    /**
     * Bootstrap package services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(dirname(__DIR__).'/Http/routes.php');

        $this->loadTranslationsFrom(dirname(__DIR__).'/Resources/lang', 'mercadopago');

        $this->loadViewsFrom(dirname(__DIR__).'/Resources/views', 'mercadopago');

        $this->publishes([
            dirname(__DIR__).'/Resources/assets' => public_path('vendor/mercadopago'),
        ], 'mercadopago-assets');
    }
}
