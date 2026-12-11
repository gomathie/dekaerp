<?php

return [
    'tabs' => [
        'overview' => 'Resumen',
        'details'  => 'Detalles',
        'billing'  => 'Plan y facturación',
        'modules'  => 'Módulos',
        'people'   => 'Usuarios y accesos',
        'money'    => 'Dinero',
        'branches' => 'Sucursales',
    ],
    'chips' => [
        'active'          => 'Activa',
        'inactive'        => 'Inactiva',
        'commercial'      => 'Comercial',
        'test'            => 'Prueba',
        'seats-unlimited' => ':used puestos usados · sin límite',
        'seats'           => ':used de :limit puestos usados',
    ],
    'cards' => [
        'users' => [
            'heading'   => 'Usuarios y accesos',
            'title'     => ':users usuarios, :admins administradores',
            'body'      => ':names administran esta empresa.',
            'body-none' => 'Aún no hay administrador.',
            'cta'       => 'Gestionar usuarios',
        ],
        'setup' => [
            'heading'       => 'Configuración',
            'cta'           => 'Resolver',
            'administrator' => [
                'title' => 'Aún no hay administrador',
                'body'  => 'Nadie puede iniciar sesión para gestionar esta empresa. Añada un administrador.',
            ],
            'logo' => [
                'title' => 'Falta el logotipo',
                'body'  => 'Las facturas y pedidos se imprimen sin logotipo hasta que se añada.',
            ],
            'ready' => [
                'title' => 'Lista',
                'body'  => 'Un administrador puede iniciar sesión y los documentos llevan el logotipo.',
            ],
        ],
    ],
    'money' => [
        'title'     => 'Monedas',
        'default'   => 'Moneda predeterminada',
        'permitted' => 'Monedas en los documentos',
    ],
];
