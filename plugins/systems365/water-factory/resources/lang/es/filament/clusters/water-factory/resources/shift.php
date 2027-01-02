<?php

return [
    'saved'      => 'Turno guardado.',
    'navigation' => [
        'title' => 'Producción por turno',
    ],
    'form' => [
        'fields' => [
            'produced-on'       => 'Fecha',
            'shift-name'        => 'Turno',
            'work-center'       => 'Línea',
            'product'           => 'Producto',
            'good-bags'         => 'Bolsas buenas',
            'rejected-sachets'  => 'Sobres rechazados',
            'film-used'         => 'Película usada (kg)',
            'film-lot'          => 'Lote de película',
            'packing-used'      => 'Bolsas de empaque usadas',
            'packaging-waste'   => 'Bolsas exteriores dañadas',
            'from-register'     => 'Se toma del registro de embolsadores.',
            'labels-used'       => 'Etiquetas usadas',
            'downtime-minutes'  => 'Parada (minutos)',
            'downtime-reason'   => 'Motivo de la parada',
            'notes'             => 'Notas',
            'state'             => 'Estado',
            'started-by'        => 'Iniciado por',
            'started-at'        => 'Iniciado el',
            'lot'               => 'Lote',
            'order'             => 'Orden de fabricación',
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
        'materials' => [
            'issued'   => 'Bolsas entregadas',
            'expected' => 'Bolsas que deben volver',
            'check'    => 'Último control de bolsas',
            'none'     => 'Aún no hay control de bolsas',
            'variance' => 'Diferencia',
        ],
        'sections' => [
            'materials' => 'Materiales y control de bolsas',
            'shift'     => 'Turno',
        ],
    ],
    'actions' => [
        'issue-materials' => [
            'label'        => 'Entregar materiales',
            'heading'      => 'Entregar materiales',
            'description'  => 'Mueve rollos de película y bolsas exteriores del almacén a la planta de producción.',
            'bags'         => 'Bolsas exteriores',
            'rolls'        => 'Rollos de película',
            'notification' => 'Materiales entregados',
        ],
        'return-materials' => [
            'label'          => 'Recibir bolsas devueltas',
            'heading'        => 'Contar las bolsas que volvieron',
            'description'    => 'Bolsas que deben volver: :expected',
            'bags'           => 'Bolsas contadas de vuelta',
            'rolls'          => 'Rollos de película sin usar devueltos',
            'notification'   => 'Devolución registrada. Diferencia de bolsas: :variance',
            'notification-0' => 'Devolución registrada. Las bolsas cuadran.',
        ],
        'submit' => [
            'label'              => 'Enviar',
            'notification'       => 'Turno enviado. El lote queda retenido para calidad.',
            'notification-ready' => 'Turno enviado. Las bolsas están listas para vender.',
            'film-beyond-issued' => 'Este turno usó :kg kg de film más de lo que se le entregó. Revise el film usado o regístrelo en el control de bolsas. ¿Enviar de todos modos?',
        ],
        'reverse' => [
            'label'        => 'Revertir',
            'reason'       => 'Motivo',
            'notification' => 'Turno revertido',
        ],
    ],
    'register' => [
        'title'  => 'Registro de embolsadores',
        'fields' => [
            'bagger'          => 'Embolsador',
            'assigned'        => 'Bolsas entregadas',
            'unused-returned' => 'Bolsas sin usar devueltas',
            'finished'        => 'Terminadas',
            'exchanged'       => 'Bolsas dañadas cambiadas',
            'exchanged-help'  => 'Solo informativo: se usa el conteo de mermas del turno.',
        ],
        'exchanges-warning' => 'Las bolsas cambiadas suman más que el conteo de mermas del turno. Revise uno de los dos.',
        'actions'           => [
            'add' => 'Añadir embolsador',
        ],
    ],
];
