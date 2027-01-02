<?php

return [
    'base-currency' => [
        'title'       => 'Sarafu ya msingi',
        'description' => 'Badilisha sarafu ya uhasibu ya kampuni ambayo tayari ina maingizo. Ni kwa Msimamizi Mkuu pekee, na hurekodiwa kwenye kumbukumbu za shughuli.',
        'action'      => 'Badilisha sarafu ya msingi',
        'warning'     => 'Kampuni hii ina maingizo :count yaliyorekodiwa. Yatabaki na sarafu na kiwango chake, lakini ripoti kuanzia sasa zitatumia sarafu mpya ya msingi. Mabadiliko, jina lako na sababu yako hurekodiwa.',
        'changed'     => 'Sarafu ya msingi imebadilishwa',
        'fields'      => [
            'currency'           => 'Sarafu mpya ya msingi',
            'reason'             => 'Sababu',
            'move-journals'      => 'Hamisha pia majarida matupu ya fedha taslimu na benki',
            'move-journals-help' => 'Majarida ya fedha taslimu na benki katika sarafu ya zamani yasiyo na maingizo yanahamia sarafu mpya. Yenye maingizo yanabaki na sarafu yake.',
        ],
    ],

    'sale-currency' => [
        'title'       => 'Swali la sarafu kwenye ankara mpya',
        'description' => 'Kwa kampuni zinazouza kwa sarafu zaidi ya moja.',
        'field'       => 'Uliza kila mauzo ni kwa sarafu gani',
        'helper'      => 'Ankara mpya, nukuu ya bei au oda ya mauzo kwanza inauliza sarafu na, kwa sarafu ya kigeni, inathibitisha kiwango cha ubadilishaji cha siku. Huulizwa tu kampuni ikiwa na sarafu zaidi ya moja.',
    ],

    'goods-cost' => [
        'title'       => 'Akaunti ya gharama ya bidhaa zilizouzwa',
        'description' => 'Kwa kampuni zinazonunua bidhaa ili kuuza tena.',
        'field'       => 'Akaunti ya kawaida ya gharama ya bidhaa zilizouzwa',
        'helper'      => 'Hutumika kwa bidhaa zilizonunuliwa kwenye ankara pale bidhaa na kundi lake hazina akaunti. Acha wazi ili kutumia akaunti ya kwanza ya gharama ya bidhaa zilizouzwa.',
    ],

    'accounting-setup' => [
        'title'        => 'Uhasibu haujawekwa',
        'description'  => 'Kampuni hii bado haina chati ya akaunti wala daftari za mauzo na manunuzi, kwa hiyo haiwezi kutoa ankara wala kupokea malipo.',
        'action'       => 'Weka uhasibu',
        'done'         => 'Uhasibu umewekwa. Kampuni inaweza kutoa ankara sasa.',
        'not-possible' => 'Uhasibu haukuweza kuwekwa: hakuna kampuni ya kunakili chati ya akaunti.',
        'refused'      => 'Huwezi kuweka uhasibu wa kampuni hii.',
    ],

    'write-off' => [
        'title'       => 'Akaunti ya kufuta madeni',
        'description' => 'Mahali ambapo Futa deni hurekodi salio lisilolipwa la ankara ya mteja.',
        'field'       => 'Akaunti ya kufuta madeni',
        'helper'      => 'Kwa kawaida akaunti ya gharama ya madeni mabaya. Kila ufutaji wa kampuni hii huenda kwake; haibadilishwi kwenye dirisha la kufuta. Acha wazi ili kuzima Futa deni.',
    ],
];
