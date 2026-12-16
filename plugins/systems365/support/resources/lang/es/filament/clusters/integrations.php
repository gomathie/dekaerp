<?php

return [
    'group'      => 'General',
    'title'      => 'Integraciones',
    'subheading' => 'Conexiones con servicios externos que usan todas las empresas. Solo un superadministrador ve esta página.',
    'none'       => 'Todavía no hay integraciones disponibles.',

    'errors' => [
        'not-allowed' => 'Solo un superadministrador activo puede cambiar las integraciones.',
    ],

    'companies' => [
        'title'        => 'Conexiones de las empresas',
        'description'  => 'Cada servicio externo que han conectado las empresas cliente y las empresas que lo usan. Solo lectura.',
        'empty'        => 'Ninguna empresa ha conectado todavía un servicio externo.',
        'count'        => '{1} :count empresa|[2,*] :count empresas',
        'changed-in'   => 'Se cambia en :place',
        'company-page' => 'Página de la empresa › Correo y SMS',
        'columns'      => [
            'company'  => 'Empresa',
            'provider' => 'Proveedor',
            'status'   => 'Estado',
            'checked'  => 'Última comprobación',
        ],
        'statuses' => [
            'working' => 'Funciona',
            'failing' => 'Con fallos',
            'waiting' => 'En espera',
            'off'     => 'Desactivado',
        ],
        'services' => [
            'email' => 'Servidor de correo',
            'sms'   => 'SMS',
        ],
    ],
];
