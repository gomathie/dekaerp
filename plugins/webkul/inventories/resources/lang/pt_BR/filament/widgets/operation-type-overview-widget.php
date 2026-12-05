<?php

return [
    'tabs' => [
        'all'        => 'Todos',
        'receipts'   => 'Recebimentos',
        'deliveries' => 'Ordens de entrega',
        'internal'   => 'Transferências internas',
    ],

    'empty' => [
        'no-warehouse' => [
            'heading'     => 'Nenhum armazém ainda',
            'description' => 'Recebimentos, entregas e transferências partem de um armazém. Crie um e eles aparecerão aqui.',
            'action'      => 'Criar armazém',
        ],

        'none' => [
            'heading'     => 'Nada para mostrar aqui',
            'description' => 'Nenhum tipo de operação deste tipo está configurado para esta empresa.',
        ],
    ],
];
