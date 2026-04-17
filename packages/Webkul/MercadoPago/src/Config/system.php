<?php

return [
    [
        'key'    => 'sales.payment_methods.mercadopago',
        'name'   => 'MercadoPago',
        'info'   => 'Checkout Pro — redirige al sitio de MercadoPago para el pago',
        'sort'   => 3,
        'fields' => [
            [
                'name'          => 'title',
                'title'         => 'Título',
                'type'          => 'text',
                'default_value' => 'MercadoPago',
                'channel_based' => true,
                'locale_based'  => true,
            ],
            [
                'name'          => 'description',
                'title'         => 'Descripción',
                'type'          => 'textarea',
                'default_value' => 'Pagá con tarjeta, efectivo o transferencia',
                'channel_based' => true,
                'locale_based'  => true,
            ],
            [
                'name'          => 'active',
                'title'         => 'Estado',
                'type'          => 'boolean',
                'default_value' => false,
                'channel_based' => true,
            ],
            [
                'name'          => 'sandbox',
                'title'         => 'Modo Sandbox (Pruebas)',
                'type'          => 'boolean',
                'default_value' => true,
                'channel_based' => true,
            ],
            [
                'name'       => 'access_token',
                'title'      => 'Access Token (Producción)',
                'type'       => 'password',
                'channel_based' => true,
                'validation' => 'required_if:sandbox,0',
            ],
            [
                'name'       => 'public_key',
                'title'      => 'Public Key (Producción)',
                'type'       => 'password',
                'channel_based' => true,
                'validation' => 'required_if:sandbox,0',
            ],
            [
                'name'       => 'sandbox_access_token',
                'title'      => 'Access Token Sandbox',
                'type'       => 'password',
                'channel_based' => true,
                'validation' => 'required_if:sandbox,1',
            ],
            [
                'name'       => 'sandbox_public_key',
                'title'      => 'Public Key Sandbox',
                'type'       => 'password',
                'channel_based' => true,
                'validation' => 'required_if:sandbox,1',
            ],
            [
                'name'       => 'webhook_secret',
                'title'      => 'Webhook Secret (para verificar notificaciones)',
                'type'       => 'password',
                'channel_based' => true,
            ],
            [
                'name'          => 'sort',
                'title'         => 'Orden',
                'type'          => 'text',
                'default_value' => '3',
                'validation'    => 'numeric',
            ],
        ],
    ],
];
