<?php

return [
    'header-actions' => [
        'delete' => [
            'notification' => [
                'title' => 'Mwombaji amefutwa',
                'body'  => 'Mwombaji amefutwa kwa mafanikio.',
            ],
        ],

        'refuse' => [
            'title'        => 'Sababu ya kukataa',
            'form'         => [
                'fields' => [
                    'notify'   => 'Arifu',
                    'email-to' => 'Tuma kwa',
                ],
            ],
            'no-email'     => 'Mgombea hana anwani ya barua pepe, kwa hiyo barua ya kukataliwa haiwezi kutumwa.',
            'email-failed' => [
                'title' => 'Mwombaji amekataliwa, barua pepe haikutumwa',
                'body'  => 'Ukataaji umehifadhiwa, lakini barua pepe haikuweza kutumwa. Angalia anwani na mipangilio ya barua pepe ya kampuni.',
            ],
            'notification' => [
                'title' => 'Mwombaji amekataliwa',
                'body'  => 'Mwombaji amekataliwa kwa mafanikio.',
            ],
        ],

        'reopen' => [
            'title'        => 'Rejesha mwombaji aliyekataliwa',
            'notification' => [
                'title' => 'Mwombaji amefunguliwa upya',
                'body'  => 'Mwombaji amefunguliwa upya kwa mafanikio.',
            ],
        ],

        'state' => [
            'notification' => [
                'title' => 'Hali ya mwombaji imesasishwa',
                'body'  => 'Hali ya mwombaji imesasishwa kwa mafanikio.',
            ],
        ],
    ],

    'mail' => [
        'application-refused' => [
            'subject' => 'Ombi lako la kazi: :application',
        ],
    ],
];
