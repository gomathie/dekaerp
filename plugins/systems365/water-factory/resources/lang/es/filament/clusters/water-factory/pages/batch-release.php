<?php

return [
    'navigation' => [
        'title' => 'Liberación de lotes',
    ],
    'title' => 'Liberación de lotes',
    'yes'   => 'Sí',
    'columns' => [
        'lot'               => 'Lote',
        'product'           => 'Producto',
        'state'             => 'Estado',
        'released-by-maker' => 'Liberado por quien fabricó',
    ],
    'fields' => [
        'passed' => 'Aprobado',
        'reason' => 'Motivo',
    ],
    'actions' => [
        'release'    => 'Liberar',
        'reject'     => 'Rechazar',
        'hold-again' => 'Retener de nuevo',
    ],
    'notifications' => [
        'released' => 'Lote liberado',
        'rejected' => 'Lote rechazado y desechado',
        'held'     => 'Lote retenido de nuevo',
    ],
];
