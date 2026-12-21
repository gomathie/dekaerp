<?php

return [
    'model'      => 'Dinheiro no portão',
    'navigation' => [
        'title' => 'Dinheiro no portão',
    ],
    'columns' => [
        'collected-at' => 'Recebido',
        'held-by'      => 'Com',
        'customer'     => 'Cliente',
        'vehicle'      => 'Veículo',
        'method'       => 'Pago em',
        'reference'    => 'Referência',
        'amount'       => 'Valor',
        'state'        => 'Situação',
    ],
    'filters' => [
        'held' => 'Ainda não entregue',
    ],
    'states' => [
        'held'        => 'Em posse',
        'handed_over' => 'Entregue',
    ],
    'methods' => [
        'cash' => 'Dinheiro',
        'momo' => 'Mobile Money',
    ],
    'reported-by-phone' => 'informado por telefone',
    'actions'           => [
        'record' => [
            'label'          => 'Registrar dinheiro',
            'load'           => 'Para qual carga',
            'held-by'        => 'Dinheiro com',
            'held-by-help'   => 'Para um vigia que ligou. Deixe vazio se for seu.',
            'held-by-name'   => 'Ou o nome dele, se não tiver conta',
            'notification'   => 'Dinheiro registrado.',
        ],
        'handover' => [
            'label'        => 'Entrega',
            'collections'  => 'Dinheiro contado',
            'counted'      => 'Valor contado',
            'notification' => 'Entrega feita.',
            'short'        => 'Entrega feita. Faltou dinheiro; está na lista de diferenças.',
        ],
    ],
];
