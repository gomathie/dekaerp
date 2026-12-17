<?php

return [
    'navigation' => [
        'title' => 'Liberação de lotes',
    ],
    'title' => 'Liberação de lotes',
    'yes'   => 'Sim',
    'columns' => [
        'lot'               => 'Lote',
        'product'           => 'Produto',
        'state'             => 'Estado',
        'released-by-maker' => 'Liberado por quem fabricou',
    ],
    'fields' => [
        'passed' => 'Aprovado',
        'reason' => 'Motivo',
    ],
    'actions' => [
        'release'    => 'Liberar',
        'reject'     => 'Rejeitar',
        'hold-again' => 'Reter de novo',
    ],
    'notifications' => [
        'released' => 'Lote liberado',
        'rejected' => 'Lote rejeitado e sucateado',
        'held'     => 'Lote retido de novo',
    ],
];
