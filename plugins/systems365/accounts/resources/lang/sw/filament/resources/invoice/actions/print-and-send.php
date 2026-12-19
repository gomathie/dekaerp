<?php

return [
    'title'          => 'Chapisha na tuma',
    'confirms-draft' => 'Kutuma kunathibitisha ankara hii: inaacha kuwa rasimu na kupata namba yake.',

    'modal' => [
        'title' => 'Hakiki ankara',

        'form' => [
            'partners'         => 'Mteja',
            'subject'          => 'Kichwa',
            'description'      => 'Maelezo',
            'files'            => 'Kiambatisho',
            'attach-pdf'       => 'Ambatisha ankara kama PDF',
            'attach-statement' => 'Ambatisha taarifa ya akaunti ya mteja',
            'copy-me'          => 'Nitumie nakala (:email)',
        ],

        'action' => [
            'submit' => [
                'title' => 'Tuma',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title'   => 'Ankara imetumwa',
                'body'    => 'Ankara imetumwa kikamilifu.',
                'sent-to' => 'Imetumwa kwa :recipients.',
            ],

            'no-recipient' => [
                'title' => 'Hakuna kilichotumwa',
                'body'  => 'Hakuna mwasiliani uliyemchagua aliye na barua pepe. Ongeza barua pepe kwa mwasiliani au chagua mwasiliani mwingine.',
            ],
        ],
    ],

    'message' => [
        'subject'   => 'Ankara ya :partner (Kumb. :number)',
        'greeting'  => 'Mpendwa :name,',
        'body'      => 'Ankara yako :number kutoka :company ya :amount sasa inapatikana. Tafadhali panga malipo mapema iwezekanavyo.',
        'bank'      => 'Unapofanya malipo, tafadhali taja kumbukumbu :number kwa akaunti :account.',
        'questions' => 'Ukiwa na swali lolote, usisite kuwasiliana nasi.',
        'regards'   => 'Wako mwaminifu,',
    ],

    'card' => [
        'invoice'      => 'Ankara :number',
        'amount'       => 'Kiasi',
        'balance'      => 'Salio linalodaiwa',
        'invoice-date' => 'Tarehe ya ankara',
        'due-date'     => 'Tarehe ya mwisho',
    ],
];
