<?php

return [
    'navigation' => [
        'title' => 'Mipangilio',
    ],

    'title'      => 'Mipangilio ya kiwanda cha maji',
    'subheading' => 'Mipangilio ya :company. Nafasi huwashwa na kuzimwa kwa kila kampuni.',
    'no-company' => 'Chagua kampuni kwanza: mipangilio ya kiwanda cha maji huhifadhiwa kwa kila kampuni.',

    'sections' => [
        'status' => 'Hali',
    ],

    'fields' => [
        'lot-prefix'  => 'Kiambishi cha kundi',
        'shift-names' => 'Majina ya zamu',
        'checklist'   => 'Ukaguzi wa ubora',
    ],

    'status' => [
        'enabled'  => 'Nafasi ya kiwanda cha maji imewashwa kwa kampuni hii',
        'disabled' => 'Nafasi ya kiwanda cha maji imezimwa kwa kampuni hii',
    ],

    'actions' => [
        'defaults' => [
            'label'        => 'Hifadhi chaguo-msingi za kiwanda',
            'notification' => 'Chaguo-msingi za kiwanda zimehifadhiwa',
        ],

        'enable' => [
            'label'        => 'Washa kiwanda cha maji',
            'heading'      => 'Washa nafasi ya kiwanda cha maji kwa kampuni hii?',
            'description'  => 'Usanidi na skrini za kiwanda zinapatikana kwa watumiaji wa kampuni hii walio na ruhusa zinazolingana.',
            'notification' => 'Kiwanda cha maji kimewashwa',
        ],

        'disable' => [
            'label'        => 'Zima kiwanda cha maji',
            'heading'      => 'Zima nafasi ya kiwanda cha maji kwa kampuni hii?',
            'description'  => 'Nafasi inafichwa. Bidhaa na hisa zilizopo zinabaki, na kuiwasha tena kunarudisha ufikiaji.',
            'notification' => 'Kiwanda cha maji kimezimwa',
        ],
    ],
];
