<?php

return [
    'tabs' => [
        'all'        => 'Todos',
        'receipts'   => 'Recepciones',
        'deliveries' => 'Órdenes de entrega',
        'internal'   => 'Transferencias internas',
    ],

    'empty' => [
        'no-warehouse' => [
            'heading'     => 'Todavía no hay almacén',
            'description' => 'Las recepciones, entregas y transferencias parten de un almacén. Cree uno y aparecerán aquí.',
            'action'      => 'Crear almacén',
        ],

        'none' => [
            'heading'     => 'Nada que mostrar aquí',
            'description' => 'No hay tipos de operación de este tipo configurados para esta empresa.',
        ],
    ],
];
