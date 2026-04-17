<?php

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use ProyectosWebsite\MercadoPago\Http\Controllers\MercadoPagoController;

Route::group(['middleware' => ['web']], function () {
    Route::prefix('mercadopago')->group(function () {
        Route::get('/redirect', [MercadoPagoController::class, 'redirect'])
            ->name('mercadopago.redirect');

        Route::get('/success', [MercadoPagoController::class, 'success'])
            ->name('mercadopago.success');

        Route::get('/pending', [MercadoPagoController::class, 'pending'])
            ->name('mercadopago.pending');

        Route::get('/failure', [MercadoPagoController::class, 'failure'])
            ->name('mercadopago.failure');
    });
});

// El webhook de MercadoPago no envía CSRF token — se verifica con X-Signature propia
Route::post('mercadopago/webhook', [MercadoPagoController::class, 'webhook'])
    ->withoutMiddleware(VerifyCsrfToken::class)
    ->name('mercadopago.webhook');
