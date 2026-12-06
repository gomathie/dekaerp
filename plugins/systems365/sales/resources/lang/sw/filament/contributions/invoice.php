<?php

return [
    'create-sale-order' => [
        'label'    => 'Unda oda ya mauzo',
        'helper'   => 'Ankara inapothibitishwa, oda ya mauzo iliyothibitishwa huundwa kutoka kwake, pamoja na uwasilishaji wa bidhaa za ghalani, ili ionekane kwenye Mauzo na Hisa.',
        'required' => 'Inahitajika: kampuni hii hurekodi thamani ya hisa bidhaa zinaposogea, hivyo mauzo ya bidhaa za hisa daima huunda agizo la mauzo na uwasilishaji.',
    ],

    'linked-order' => [
        'label' => 'Oda ya mauzo',
    ],
    'goods-delivered-now' => [
        'label'  => 'Mteja amechukua bidhaa',
        'helper' => 'Hurekodi uwasilishaji kuwa umekamilika ankara inapothibitishwa. Ondoa alama ili ghala liushughulikie.',
    ],

    'delivery' => [
        'label'               => 'Uwasilishaji',
        'waiting'             => 'Inasubiri ghala',
        'done'                => 'Imewasilishwa',
        'mark-delivered'      => 'Wasilisha',
        'confirm-heading'     => 'Rekodi uwasilishaji?',
        'confirm-description' => 'Bidhaa za ankara hii zitarekodiwa kuwa zimewasilishwa na kutolewa ghalani. Bidhaa zisizo na hisa za kutosha zitaendelea kusubiri.',
        'delivered'           => 'Uwasilishaji umerekodiwa.',
        'not-enough-stock'    => 'Baadhi ya bidhaa hazipo ghalani; bado zinasubiri kwenye Hisa.',
    ],

    'delete' => [
        'question'  => '{1} Ghairi pia oda ya mauzo :orders na uwasilishaji wake?|[2,*] Ghairi pia oda za mauzo :orders na uwasilishaji wake?',
        'yes'       => 'Ndiyo, ghairi',
        'no'        => 'Hapana, iache ili itozwe ankara baadaye',
        'stays'     => '{1} Oda ya mauzo :orders inabaki na inarudi kwenye "Ya kutoza ankara".|[2,*] Oda za mauzo :orders zinabaki na zinarudi kwenye "Ya kutoza ankara".',
        'cancelled' => 'Zimeghairiwa: :orders.',
    ],
];
