<?php

return [
    'model'      => 'Diferencia',
    'navigation' => [
        'title' => 'Diferencias',
    ],
    'columns' => [
        'kind'       => 'Qué',
        'quantity'   => 'Cantidad',
        'amount'     => 'Importe',
        'state'      => 'Estado',
        'opened'     => 'Encontrada',
        'decided-by' => 'Decidido por',
        'reason'     => 'Motivo',
        'charged'    => 'Cargado a',
    ],
    'actions' => [
        'decide' => [
            'label'        => 'Decidir',
            'decision'     => 'Decisión',
            'write-off'    => 'Dar de baja',
            'charge'       => 'Cargar a una persona',
            'person'       => 'Persona',
            'notification' => 'Decisión registrada.',
        ],
        'undo' => [
            'label'        => 'Deshacer decisión',
            'reason'       => '¿Por qué la decisión es incorrecta?',
            'notification' => 'Decisión deshecha. La diferencia vuelve a estar abierta.',
        ],
        'change' => [
            'label'        => 'Editar decisión',
            'notification' => 'Decisión cambiada.',
        ],
    ],
];
