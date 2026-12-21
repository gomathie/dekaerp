<?php

return [
    'model'      => 'Mauzo ya getini',
    'navigation' => [
        'title' => 'Mauzo ya getini',
    ],
    'columns' => [
        'date'      => 'Tarehe',
        'customer'  => 'Mteja',
        'vehicle'   => 'Gari',
        'sold'      => 'Mifuko iliyouzwa',
        'loaded'    => 'Mifuko iliyopakiwa',
        'invoice'   => 'Ankara',
        'on-credit' => 'Kwa mkopo',
    ],
    'filters' => [
        'to-load' => 'Bado kupakiwa',
    ],
    'actions' => [
        'load' => [
            'label'        => 'Pakia',
            'quantity'     => 'Mifuko iliyopakiwa sasa',
            'notification' => 'Mifuko :quantity imepakiwa.',
            'below-stock'  => 'Kilichopakiwa kinazidi stoo iliyorekodiwa. Kundi jipya zaidi limeshuka chini ya sifuri; kagua rekodi za zamu.',
        ],
        'sell' => [
            'label'         => 'Mauzo ya getini',
            'customer'      => 'Mteja',
            'customer-help' => 'Acha wazi kwa dereva wa kupita.',
            'driver'        => 'Dereva',
            'driver-help'   => 'Chagua au ongeza dereva. Kumchagua kunajaza mteja wake wa kawaida.',
            'driver-phone'  => 'Simu ya dereva',
            'product'       => 'Bidhaa',
            'on-credit'     => 'Kwa mkopo',
            'paid-into'     => 'Imelipwa kwenye',
            'notification'  => 'Mauzo yamerekodiwa na ankara imetolewa.',
        ],
    ],
];
