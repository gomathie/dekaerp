<?php

return [
    'model'      => 'Siku ya kiwanda',
    'navigation' => [
        'title' => 'Siku za kiwanda',
    ],
    'columns' => [
        'date'          => 'Siku',
        'opening'       => 'Mwanzo',
        'produced'      => 'Imezalishwa',
        'loaded-gate'   => 'Imepakiwa getini',
        'loaded-trucks' => 'Imepakiwa kwenye malori',
        'expected'      => 'Inatarajiwa sakafuni',
        'counted'       => 'Imehesabiwa sakafuni',
        'variance'      => 'Tofauti',
    ],
    'actions' => [
        'close' => [
            'label'        => 'Funga siku',
            'figures'      => 'Siku hadi sasa',
            'notification' => 'Siku imefungwa.',
            'difference'   => 'Siku imefungwa. Hesabu inatofautiana kwa mifuko :variance; iko kwenye orodha ya tofauti.',
        ],
    ],
];
