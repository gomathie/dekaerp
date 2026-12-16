<?php

return [
    'navigation' => [
        'documents' => 'Nyaraka',
        'fuel'      => 'Daftari la mafuta',
        'services'  => 'Daftari la huduma',
    ],

    'models' => [
        'document'      => 'Hati',
        'fuel-entry'    => 'Ujazaji wa mafuta',
        'service-entry' => 'Huduma',
    ],

    'fields' => [
        'subject'           => 'Kwa',
        'subject-vehicle'   => 'Gari',
        'subject-driver'    => 'Dereva',
        'vehicle'           => 'Gari',
        'driver'            => 'Dereva',
        'type'              => 'Aina',
        'number'            => 'Namba',
        'issued-at'         => 'Ilitolewa au inaanza',
        'expires-at'        => 'Inaisha',
        'expires-at-helper' => 'Acha wazi kama haiishi muda.',
        'file'              => 'Nakala au picha',
        'open-file'         => 'Fungua',
        'notes'             => 'Maelezo',
        'contract'          => 'Gharama ya mkataba',
        'contract-helper'   => 'Kwa ukodishaji, kukodi au bima inayolipwa kila mwezi au kila mwaka. Kampuni ikitumia Usafirishaji, kila kipindi kinarekodiwa kama gharama ya gari.',
        'recurring-amount'  => 'Kiasi kwa kipindi',
        'period'            => 'Kila',
        'company'           => 'Kampuni',
        'filled-at'         => 'Wakati wa kujaza',
        'fuel-type'         => 'Mafuta',
        'litres'            => 'Lita',
        'amount'            => 'Kiasi kilicholipwa',
        'odometer'          => 'Odomita (km)',
        'odometer-helper'   => 'Usomaji kwenye dashibodi. Hauwezi kuwa chini ya usomaji wa mwisho.',
        'station'           => 'Kituo',
        'receipt'           => 'Risiti',
        'co2'               => 'CO2 (kg)',
        'consumption'       => 'L/100 km',
        'consumption-help'  => 'Lita zilizowekwa tangu ujazaji wa mwisho wenye usomaji wa odomita, kwa kila km 100. Ni sahihi tangi likijazwa kamili mara zote mbili.',
        'expense'           => 'Imerekodiwa kama gharama',
        'serviced-at'       => 'Tarehe',
        'description'       => 'Kazi iliyofanywa',
        'vendor'            => 'Gereji',
        'started-at'        => 'Kuanzia',
        'ended-at'          => 'Hadi',
        'planned'           => 'Imepangwa',
        'trip'              => 'Safari',
    ],

    'status' => [
        'expired'   => 'Imeisha muda',
        'expiring'  => 'Inaisha hivi karibuni',
        'valid'     => 'Halali',
        'no-expiry' => 'Haiishi muda',
    ],

    'filters' => [
        'attention' => 'Inahitaji kushughulikiwa',
    ],

    'widget' => [
        'expired'              => 'Nyaraka zilizoisha muda',
        'expired-description'  => 'Bado hazijabadilishwa na mpya',
        'expiring'             => 'Zinaisha hivi karibuni',
        'expiring-description' => 'Ndani ya muda wa tahadhari katika mipangilio ya Magari',
        'missing'              => 'Hakuna kilichohifadhiwa',
        'missing-description'  => 'Magari na madereva hai wasio na hati yoyote',
    ],

    'overview' => [
        'expired'  => '{1} Hati :count ya gari au dereva imeisha muda|[2,*] Nyaraka :count za magari au madereva zimeisha muda',
        'expiring' => '{1} Hati :count ya gari au dereva inaisha hivi karibuni|[2,*] Nyaraka :count za magari au madereva zinaisha hivi karibuni',
    ],

    'checker' => [
        'expired'  => ':subject: :type iliisha muda tarehe :date.',
        'expiring' => ':subject: :type inaisha muda tarehe :date.',
        'vehicle'  => 'Gari :name',
        'driver'   => 'Dereva :name',
    ],

    'assignments' => [
        'title'       => 'Madereva',
        'current'     => 'Dereva sasa',
        'nobody'      => 'Hakuna aliyepangiwa',
        'assign'      => 'Panga dereva',
        'plan'        => 'Panga dereva wa baadaye',
        'from'        => 'Anachukua kuanzia',
        'start'       => 'Anza sasa',
        'end'         => 'Maliza',
        'planned'     => 'Imepangwa',
        'on-the-road' => 'Bado anaendesha',
        'saved'       => 'Historia ya madereva imehifadhiwa',
    ],

    'odometer' => [
        'title'   => 'Odomita na dereva',
        'empty'   => 'Bado hakuna usomaji wa odomita.',
        'at'      => 'Lini',
        'source'  => 'Chanzo',
        'sources' => [
            'fuel'    => 'Mafuta',
            'service' => 'Huduma',
            'booking' => 'Uhifadhi',
            'trip'    => 'Safari',
        ],
    ],

    'settings' => [
        'section'           => 'Nyaraka',
        'alert-days'        => 'Onya kabla ya kuisha muda (siku)',
        'alert-days-helper' => 'Hati inayoisha ndani ya siku hizi inaonyeshwa kama inaisha hivi karibuni.',
    ],

    'errors' => [
        'document-one-subject'          => 'Chagua gari moja au dereva mmoja kwa hati hii.',
        'document-type-mismatch'        => 'Aina hii ya hati haihusiani na gari au dereva huyo.',
        'document-expires-before-issue' => 'Tarehe ya kuisha haiwezi kuwa kabla ya tarehe ya kutolewa.',
        'contract-not-allowed'          => 'Huruhusiwi kuweka au kubadilisha kiasi cha mikataba.',
        'contract-amount'               => 'Kiasi kwa kipindi lazima kiwe zaidi ya sifuri.',
        'contract-period'               => 'Chagua mkataba unalipwa mara ngapi.',
        'file-type'                     => 'Pakia faili ya PDF, JPEG, PNG au WebP isiyozidi MB 10.',
        'assignment-open'               => ':driver bado anaendesha gari hili. Maliza hilo kwanza.',
        'assignment-ends-before-start'  => 'Mwisho hauwezi kuwa kabla ya mwanzo.',
        'assignment-future'             => 'Wakati huo ni wa baadaye. Tumia Panga dereva wa baadaye.',
        'other-company'                 => 'Rekodi hiyo ni ya kampuni ambayo hufanyi kazi ndani yake.',
        'vehicle-required'              => 'Chagua gari kwanza.',
        'fuel-type'                     => 'Chagua mafuta.',
        'service-description'           => 'Eleza kazi iliyofanywa.',
        'date-in-future'                => 'Tarehe haiwezi kuwa ya baadaye.',
        'number'                        => 'Weka namba isiyopungua :min.',
        'odometer-invalid'              => 'Weka usomaji sahihi wa odomita kwa km.',
        'odometer-lower'                => 'Usomaji wa km :reading ni chini ya usomaji wa mwisho, km :last tarehe :date (:source). Kagua namba.',
        'cost-has-expense'              => 'Ingizo hili limerekodiwa kama gharama ya Usafirishaji, kwa hiyo haliwezi kufutwa hapa.',
    ],

    'enums' => [
        'document-type' => [
            'insurance'      => 'Bima',
            'roadworthiness' => 'Ukaguzi wa ubora wa gari',
            'permit'         => 'Kibali',
            'contract'       => 'Mkataba wa ukodishaji',
            'other'          => 'Nyingine',
            'licence'        => 'Leseni ya udereva',
            'medical'        => 'Cheti cha afya',
        ],
        'contract-period' => [
            'monthly' => 'Mwezi',
            'yearly'  => 'Mwaka',
        ],
        'fuel-type' => [
            'diesel' => 'Dizeli',
            'petrol' => 'Petroli',
            'lpg'    => 'Gesi (LPG)',
        ],
    ],
];
