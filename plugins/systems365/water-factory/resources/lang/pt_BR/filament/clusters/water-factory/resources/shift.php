<?php

return [
    'navigation' => [
        'title' => 'Produção por turno',
    ],
    'form' => [
        'fields' => [
            'produced-on'      => 'Data',
            'shift-name'       => 'Turno',
            'work-center'      => 'Linha',
            'product'          => 'Produto',
            'good-bags'        => 'Sacos bons',
            'rejected-sachets' => 'Sachês rejeitados',
            'film-used'        => 'Filme usado (kg)',
            'film-lot'         => 'Lote do filme',
            'packing-used'     => 'Sacos de embalagem usados',
            'labels-used'      => 'Etiquetas usadas',
            'downtime-minutes' => 'Parada (minutos)',
            'downtime-reason'  => 'Motivo da parada',
            'notes'            => 'Notas',
            'state'            => 'Estado',
            'lot'              => 'Lote',
            'order'            => 'Ordem de fabricação',
        ],
    ],
    'table' => [
        'columns' => [
            'produced-on' => 'Data',
            'shift-name'  => 'Turno',
            'product'     => 'Produto',
            'good-bags'   => 'Sacos bons',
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
            'notification' => 'Turno enviado. O lote fica retido para a qualidade.',
        ],
        'reverse' => [
            'label'        => 'Reverter',
            'reason'       => 'Motivo',
            'notification' => 'Turno revertido',
        ],
    ],
];
