<?php

return [
    'navigation' => [
        'title' => 'Fechamento',
    ],
    'title' => 'Fechar uma viagem',
    'fields' => [
        'trip'      => 'Viagem',
        'invoice'   => 'Fatura',
        'method'    => 'Método',
        'amount'    => 'Valor',
        'reference' => 'Referência Mobile Money',
        'counted'   => 'Dinheiro contado',
        'key'       => 'Chave de envio',
    ],
    'methods' => [
        'cash'   => 'Dinheiro',
        'momo'   => 'Mobile Money',
        'credit' => 'Crédito',
    ],
    'actions' => [
        'close' => 'Fechar viagem',
    ],
    'notifications' => [
        'closed' => 'A viagem foi fechada.',
    ],
];
