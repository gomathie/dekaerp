<?php

return [
    'actions' => [
        'from-delivery' => [
            'label'        => 'De uma entrega',
            'notification' => 'Remessa criada a partir da entrega.',
        ],
        'trip-from-deliveries' => [
            'label'        => 'Viagem a partir de entregas',
            'notification' => 'Viagem criada com as entregas escolhidas.',
        ],
        'add-deliveries' => [
            'label'        => 'Adicionar entregas',
            'notification' => 'Entregas adicionadas à viagem.',
        ],
    ],

    'fields' => [
        'delivery'        => 'Entrega',
        'deliveries'      => 'Entregas',
        'deliveries-help' => 'Entregas prontas ou concluídas que ainda não estão em uma remessa.',
    ],

    'columns' => [
        'loading-order' => 'Ordem de carregamento',
    ],

    'refused'        => 'Não foi possível fazer isso',
    'event-note'     => 'Criada a partir da entrega :delivery.',
    'delivered-note' => 'A remessa :shipment foi entregue em :date.',

    'refusals' => [
        'not-found'          => 'Essa entrega não foi encontrada.',
        'not-a-delivery'     => 'Essa operação não é uma entrega a um cliente.',
        'not-ready'          => 'A entrega :delivery está :state. Só uma entrega pronta ou concluída pode ser enviada.',
        'already-shipped'    => 'A entrega :delivery já está na remessa :shipment.',
        'no-customer'        => 'A entrega :delivery não tem cliente.',
        'none-chosen'        => 'Escolha pelo menos uma entrega.',
        'other-company'      => 'A entrega :delivery pertence a outra empresa.',
        'trip-closed'        => 'A viagem :trip já saiu. Entregas só podem ser adicionadas a uma viagem planejada ou atribuída.',
        'crew-other-company' => 'O veículo, o reboque e o motorista devem pertencer à empresa da viagem.',
    ],
];
