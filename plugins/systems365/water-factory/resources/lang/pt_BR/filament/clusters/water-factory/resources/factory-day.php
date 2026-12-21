<?php

return [
    'model'      => 'Dia de fábrica',
    'navigation' => [
        'title' => 'Dias de fábrica',
    ],
    'columns' => [
        'date'          => 'Dia',
        'opening'       => 'Abertura',
        'produced'      => 'Produzido',
        'loaded-gate'   => 'Carregado no portão',
        'loaded-trucks' => 'Carregado em caminhões',
        'expected'      => 'Esperado no chão',
        'counted'       => 'Contado no chão',
        'variance'      => 'Diferença',
    ],
    'actions' => [
        'close' => [
            'label'        => 'Fechar o dia',
            'figures'      => 'O dia até agora',
            'notification' => 'Dia fechado.',
            'difference'   => 'Dia fechado. A contagem difere em :variance sacos; está na lista de diferenças.',
        ],
    ],
];
