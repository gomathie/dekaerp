<?php

return [
    'model'      => 'Tofauti',
    'navigation' => [
        'title' => 'Tofauti',
    ],
    'columns' => [
        'kind'       => 'Nini',
        'quantity'   => 'Kiasi',
        'amount'     => 'Kiasi cha pesa',
        'state'      => 'Hali',
        'opened'     => 'Ilipatikana',
        'decided-by' => 'Iliamuliwa na',
        'reason'     => 'Sababu',
        'charged'    => 'Imetozwa kwa',
    ],
    'actions' => [
        'decide' => [
            'label'        => 'Amua',
            'decision'     => 'Uamuzi',
            'write-off'    => 'Ifute kama hasara',
            'charge'       => 'Mtoze mtu',
            'person'       => 'Mtu',
            'notification' => 'Uamuzi umerekodiwa.',
        ],
        'undo' => [
            'label'        => 'Tengua uamuzi',
            'reason'       => 'Kwa nini uamuzi si sahihi?',
            'notification' => 'Uamuzi umetenguliwa. Tofauti iko wazi tena.',
        ],
        'change' => [
            'label'        => 'Hariri uamuzi',
            'notification' => 'Uamuzi umebadilishwa.',
        ],
    ],
];
