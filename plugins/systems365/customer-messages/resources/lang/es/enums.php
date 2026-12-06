<?php

return [
    'status' => [
        'draft'     => 'Borrador',
        'scheduled' => 'Programado',
        'sending'   => 'Enviando',
        'sent'      => 'Enviado',
    ],

    'audience' => [
        'one'    => 'Un cliente',
        'tag'    => 'Clientes con una etiqueta',
        'all'    => 'Todos los clientes',
        'picked' => 'Elegir clientes',
    ],

    'recipient-status' => [
        'pending' => 'En espera',
        'sent'    => 'Enviado',
        'failed'  => 'Fallido',
        'skipped' => 'Omitido',
    ],

    'channel' => [
        'sms'   => 'SMS',
        'email' => 'Correo',
    ],

    'reason' => [
        'opted-out'      => 'Rechazó los mensajes',
        'no-number'      => 'Sin número de móvil',
        'invalid-number' => 'Número de móvil no válido',
        'no-email'       => 'Sin dirección de correo',
        'invalid-email'  => 'Dirección de correo no válida',
        'sms-failed'     => 'El proveedor de SMS no lo aceptó',
        'email-failed'   => 'El servidor de correo no lo aceptó',
    ],
];
