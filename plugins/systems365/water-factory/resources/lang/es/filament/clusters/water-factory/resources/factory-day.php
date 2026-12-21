<?php

return [
    'model'      => 'Día de fábrica',
    'navigation' => [
        'title' => 'Días de fábrica',
    ],
    'columns' => [
        'date'          => 'Día',
        'opening'       => 'Apertura',
        'produced'      => 'Producido',
        'loaded-gate'   => 'Cargado en portón',
        'loaded-trucks' => 'Cargado en camiones',
        'expected'      => 'Esperado en planta',
        'counted'       => 'Contado en planta',
        'variance'      => 'Diferencia',
    ],
    'actions' => [
        'close' => [
            'label'        => 'Cerrar el día',
            'figures'      => 'El día hasta ahora',
            'notification' => 'Día cerrado.',
            'difference'   => 'Día cerrado. El conteo difiere en :variance bolsas; está en la lista de diferencias.',
        ],
    ],
];
