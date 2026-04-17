<?php

return [
    'payment' => [
        'pending' => 'Tu pago está pendiente de acreditación. Te notificaremos cuando se confirme.',
        'failed'  => 'El pago fue rechazado o cancelado. Por favor, intentá con otro medio de pago.',
    ],
    'error' => [
        'preference'        => 'No se pudo iniciar el pago con MercadoPago. Por favor, intentá nuevamente.',
        'invalid-callback'  => 'La respuesta de MercadoPago no es válida. Por favor, contactá al soporte.',
        'not-approved'      => 'El pago no fue aprobado. Por favor, intentá con otro medio de pago.',
        'reference-mismatch'=> 'Error de seguridad en el pago. Por favor, contactá al soporte.',
        'processing'        => 'Ocurrió un error al procesar el pago. Por favor, intentá nuevamente.',
    ],
];
