<?php

return [
    'navigation' => [
        'title' => 'Ajustes',
    ],

    'title'      => 'Ajustes de la fábrica de agua',
    'subheading' => 'Ajustes de :company. El espacio se activa y se desactiva por empresa.',
    'no-company' => 'Seleccione primero una empresa: los ajustes de la fábrica de agua se guardan por empresa.',

    'sections' => [
        'status' => 'Estado',
    ],

    'fields' => [
        'lot-prefix'  => 'Prefijo de lote',
        'shift-names' => 'Nombres de turno',
        'checklist'   => 'Controles de calidad',
    ],

    'status' => [
        'enabled'  => 'El espacio de fábrica de agua está activado para esta empresa',
        'disabled' => 'El espacio de fábrica de agua está desactivado para esta empresa',
    ],

    'actions' => [
        'defaults' => [
            'label'        => 'Guardar valores de fábrica',
            'notification' => 'Valores de fábrica guardados',
        ],

        'enable' => [
            'label'        => 'Activar fábrica de agua',
            'heading'      => '¿Activar el espacio de fábrica de agua para esta empresa?',
            'description'  => 'La configuración y las pantallas de la fábrica quedan disponibles para los usuarios de esta empresa que tengan los permisos correspondientes.',
            'notification' => 'Fábrica de agua activada',
        ],

        'disable' => [
            'label'        => 'Desactivar fábrica de agua',
            'heading'      => '¿Desactivar el espacio de fábrica de agua para esta empresa?',
            'description'  => 'El espacio se oculta. Los productos y el stock existentes se conservan, y al activarlo de nuevo se recupera el acceso.',
            'notification' => 'Fábrica de agua desactivada',
        ],
    ],

    'flow' => [
        'section'     => 'Cómo funciona esta fábrica',
        'description' => 'Elija una configuración y luego cambie cualquier parte. Desactivar una parte solo la oculta; no se borra nada.',
        'preset'      => 'Configuración',
        'presets'     => [
            'standard' => 'Estándar: entregas con control de calidad',
            'gate'     => 'Ventas en puerta (estilo Blue Water)',
            'custom'   => 'Combinación propia',
        ],
        'preset-descriptions' => [
            'standard' => 'Nuestros camiones entregan los pedidos y cada lote espera la liberación de calidad.',
            'gate'     => 'Los conductores compran y cargan en la puerta. Se cuentan materiales, embolsadores, el dinero de seguridad y el cierre del día. Los camiones propios siguen activos.',
        ],
        'parts' => [
            'gate_sales'           => 'Ventas y carga en puerta',
            'truck_deliveries'     => 'Entregas con nuestros camiones',
            'bagger_register'      => 'Registro de embolsadores',
            'material_check'       => 'Entrega de materiales y control de bolsas',
            'security_collections' => 'Cobros de seguridad',
            'day_close'            => 'Cierre del día con recuento en planta',
        ],
        'on'      => 'Activo',
        'off'     => 'Inactivo',
        'actions' => [
            'preset' => [
                'label'        => 'Elegir una configuración',
                'heading'      => 'Elija cómo funciona esta fábrica',
                'description'  => 'Las partes se rellenan desde la configuración. Estándar también activa la retención de calidad del producto de bolsas; Ventas en puerta la desactiva.',
                'notification' => 'Configuración guardada',
            ],
            'parts' => [
                'label'        => 'Cambiar partes',
                'notification' => 'Partes guardadas',
            ],
        ],
    ],

    'business-type' => 'Agua en bolsa',
];
