<?php

use ProyectosWebsite\MercadoPago\Payment\MercadoPago;

return [
    'mercadopago' => [
        'code'        => 'mercadopago',
        'title'       => 'MercadoPago',
        'description' => 'Pagá con tarjeta, efectivo o transferencia',
        'class'       => MercadoPago::class,
        'active'      => false,
        'sort'        => 3,
    ],
];
