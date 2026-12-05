<?php

return [
    'header-actions' => [
        'import' => [
            'label'          => 'Ingiza nambari za kundi au mfululizo',
            'heading'        => 'Ingiza nambari za kundi au mfululizo',
            'description'    => 'Chagua mstari unaofuatiliwa, kisha bandika mistari au pakia faili la CSV/XLS/XLSX la hadi 2 MiB. Mistari :max tu. Nambari zilizopo zitahifadhiwa.',
            'submit'         => 'Ingiza nambari',
            'line'           => 'Mstari wa stakabadhi',
            'paste'          => 'Bandika mistari',
            'paste-help'     => 'Mstari mmoja kwa kila nambari: number, quantity, expiration_date. Kichwa si lazima.',
            'file'           => 'Jedwali',
            'template-csv'   => 'Pakua kiolezo cha CSV',
            'template-excel' => 'Pakua kiolezo cha Excel',
            'unreadable'     => 'Faili lililopakiwa halikuweza kusomwa.',
            'title'          => 'Nambari zimeingizwa',
            'success'        => 'Mistari :count imeingizwa kwa :line. Jumla yenye nambari: :quantity :unit.',
            'over'           => 'Stakabadhi imezidi: :over :unit zaidi ya mpango wa :planned :unit. Stakabadhi bado iko wazi.',
        ],

        'print' => [
            'label' => 'Chapisha',
        ],

        'delete' => [
            'notification' => [
                'success' => [
                    'title' => 'Upokeaji umefutwa',
                    'body'  => 'Upokeaji umefutwa kwa mafanikio.',
                ],

                'error' => [
                    'title' => 'Upokeaji haukuweza kufutwa',
                    'body'  => 'Upokeaji hauwezi kufutwa kwa sababu unatumika.',
                ],
            ],
        ],
    ],
];
