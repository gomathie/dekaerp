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

    'flow' => [
        'section'     => 'Jinsi kiwanda hiki kinavyofanya kazi',
        'description' => 'Chagua mpangilio, kisha badilisha sehemu yoyote. Kuzima sehemu kunaificha tu; hakuna kinachofutwa.',
        'preset'      => 'Mpangilio',
        'presets'     => [
            'standard' => 'Kawaida: usafirishaji pamoja na ukaguzi wa ubora',
            'gate'     => 'Mauzo getini (mtindo wa Blue Water)',
            'custom'   => 'Mchanganyiko wako',
        ],
        'preset-descriptions' => [
            'standard' => 'Malori yetu husafirisha oda, na kila kundi husubiri kuruhusiwa baada ya ukaguzi wa ubora.',
            'gate'     => 'Madereva hununua na kupakia getini. Malighafi, wafungaji, pesa za walinzi na kufunga siku huhesabiwa. Malori yetu yanabaki yamewashwa.',
        ],
        'parts' => [
            'gate_sales'           => 'Mauzo na upakiaji getini',
            'truck_deliveries'     => 'Usafirishaji kwa malori yetu',
            'bagger_register'      => 'Daftari la wafungaji',
            'material_check'       => 'Utoaji wa malighafi na ukaguzi wa mifuko',
            'security_collections' => 'Makusanyo ya walinzi',
            'day_close'            => 'Kufunga siku kwa kuhesabu sakafuni',
        ],
        'on'      => 'Imewashwa',
        'off'     => 'Imezimwa',
        'actions' => [
            'preset' => [
                'label'        => 'Chagua mpangilio',
                'heading'      => 'Chagua jinsi kiwanda hiki kinavyofanya kazi',
                'description'  => 'Sehemu hujazwa kutoka kwa mpangilio. Kawaida pia huwasha uzuiaji wa ubora kwa bidhaa ya mifuko; Mauzo getini huuzima.',
                'notification' => 'Mpangilio umehifadhiwa',
            ],
            'parts' => [
                'label'        => 'Badilisha sehemu',
                'notification' => 'Sehemu zimehifadhiwa',
            ],
        ],
    ],

    'business-type' => 'Maji ya pakiti',
];
