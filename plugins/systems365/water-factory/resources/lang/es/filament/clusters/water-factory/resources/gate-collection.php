<?php

return [
    'model'      => 'Dinero en portón',
    'navigation' => [
        'title' => 'Dinero en portón',
    ],
    'columns' => [
        'collected-at' => 'Recibido',
        'held-by'      => 'En manos de',
        'customer'     => 'Cliente',
        'vehicle'      => 'Vehículo',
        'method'       => 'Pagado con',
        'reference'    => 'Referencia',
        'amount'       => 'Importe',
        'state'        => 'Estado',
    ],
    'filters' => [
        'held' => 'Aún no entregado',
    ],
    'states' => [
        'held'        => 'En custodia',
        'handed_over' => 'Entregado',
    ],
    'methods' => [
        'cash' => 'Efectivo',
        'momo' => 'Mobile Money',
    ],
    'reported-by-phone' => 'avisado por teléfono',
    'actions'           => [
        'record' => [
            'label'          => 'Registrar dinero',
            'load'           => 'Para qué carga',
            'held-by'        => 'Dinero en manos de',
            'held-by-help'   => 'Para un guardia que llamó. Déjelo vacío si es suyo.',
            'held-by-name'   => 'O su nombre, si no tiene cuenta',
            'notification'   => 'Dinero registrado.',
        ],
        'handover' => [
            'label'        => 'Entrega',
            'collections'  => 'Dinero contado',
            'counted'      => 'Importe contado',
            'notification' => 'Entrega hecha.',
            'short'        => 'Entrega hecha. Faltó dinero; está en la lista de diferencias.',
        ],
    ],
];
