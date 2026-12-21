<?php

return [
    'model'      => 'Upakiaji getini',
    'navigation' => [
        'title' => 'Upakiaji getini',
    ],
    'columns' => [
        'loaded-at'   => 'Imepakiwa',
        'customer'    => 'Mteja',
        'driver'      => 'Dereva',
        'vehicle'     => 'Gari',
        'quantity'    => 'Mifuko iliyopakiwa',
        'invoice'     => 'Ankara',
        'payment'     => 'Malipo',
        'below-stock' => 'Chini ya stoo',
    ],
    'filters' => [
        'waiting' => 'Inasubiri ankara',
    ],
    'invoice-states' => [
        'waiting' => 'Inasubiri ankara',
        'linked'  => 'Imetolewa ankara',
    ],
    'payment-states' => [
        'unpaid'        => 'Haijalipwa',
        'paid'          => 'Imelipwa',
        'on_credit'     => 'Kwa mkopo',
        'with_security' => 'Kwa mlinzi',
    ],
    'actions' => [
        'load-without-invoice' => [
            'label' => 'Pakia bila ankara',
            'notes' => 'Maelezo',
        ],
        'invoice' => [
            'label'        => 'Toa ankara',
            'notification' => 'Ankara imetolewa.',
        ],
    ],
    'reminder' => [
        'title' => 'Upakiaji unasubiri ankara yake',
        'body'  => 'Mifuko :quantity imepakiwa kwa :driver (:vehicle) bila ankara. Fungua Upakiaji getini kuitoa.',
    ],
];
