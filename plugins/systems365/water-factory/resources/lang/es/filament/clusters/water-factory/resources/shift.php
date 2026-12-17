<?php

return [
    'navigation' => [
        'title' => 'Producción por turno',
    ],
    'form' => [
        'fields' => [
            'produced-on'      => 'Fecha',
            'shift-name'       => 'Turno',
            'work-center'      => 'Línea',
            'product'          => 'Producto',
            'good-bags'        => 'Bolsas buenas',
            'rejected-sachets' => 'Sobres rechazados',
            'film-used'        => 'Película usada (kg)',
            'film-lot'         => 'Lote de película',
            'packing-used'     => 'Bolsas de empaque usadas',
            'labels-used'      => 'Etiquetas usadas',
            'downtime-minutes' => 'Parada (minutos)',
            'downtime-reason'  => 'Motivo de la parada',
            'notes'            => 'Notas',
            'state'            => 'Estado',
            'lot'              => 'Lote',
            'order'            => 'Orden de fabricación',
        ],
    ],
    'table' => [
        'columns' => [
            'produced-on' => 'Fecha',
            'shift-name'  => 'Turno',
            'product'     => 'Producto',
            'good-bags'   => 'Bolsas buenas',
            'lot'         => 'Lote',
            'state'       => 'Estado',
        ],
    ],
    'infolist' => [
        'sections' => [
            'shift' => 'Turno',
        ],
    ],
    'actions' => [
        'submit' => [
            'label'        => 'Enviar',
            'notification' => 'Turno enviado. El lote queda retenido para calidad.',
        ],
        'reverse' => [
            'label'        => 'Revertir',
            'reason'       => 'Motivo',
            'notification' => 'Turno revertido',
        ],
    ],
];
