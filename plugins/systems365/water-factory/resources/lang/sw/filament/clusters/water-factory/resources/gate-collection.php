<?php

return [
    'model'      => 'Pesa za getini',
    'navigation' => [
        'title' => 'Pesa za getini',
    ],
    'columns' => [
        'collected-at' => 'Imepokelewa',
        'held-by'      => 'Iko kwa',
        'customer'     => 'Mteja',
        'vehicle'      => 'Gari',
        'method'       => 'Njia',
        'reference'    => 'Kumbukumbu',
        'amount'       => 'Kiasi',
        'state'        => 'Hali',
    ],
    'filters' => [
        'held' => 'Bado haijakabidhiwa',
    ],
    'states' => [
        'held'        => 'Iko naye',
        'handed_over' => 'Imekabidhiwa',
    ],
    'methods' => [
        'cash' => 'Taslimu',
        'momo' => 'Mobile Money',
    ],
    'reported-by-phone' => 'imeripotiwa kwa simu',
    'actions'           => [
        'record' => [
            'label'          => 'Rekodi pesa',
            'load'           => 'Kwa upakiaji upi',
            'held-by'        => 'Pesa iko kwa',
            'held-by-help'   => 'Kwa mlinzi aliyepiga simu. Acha wazi kama ni yako.',
            'held-by-name'   => 'Au jina lake, kama hana akaunti',
            'notification'   => 'Pesa imerekodiwa.',
        ],
        'handover' => [
            'label'        => 'Makabidhiano',
            'collections'  => 'Pesa iliyohesabiwa',
            'counted'      => 'Kiasi kilichohesabiwa',
            'notification' => 'Makabidhiano yamekamilika.',
            'short'        => 'Makabidhiano yamekamilika. Pesa ilipungua; iko kwenye orodha ya tofauti.',
        ],
    ],
];
