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
];
