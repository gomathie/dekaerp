<?php

return [
    'header-actions' => [
        'create' => [
            'label' => 'Mfuatano mpya',

            'notification' => [
                'title' => 'Mfuatano umeundwa',
                'body'  => 'Mfuatano umeundwa kikamilifu.',
            ],
        ],

        'restart' => [
            'label'       => 'Namba za oda',
            'heading'     => 'Namba za oda na uhamisho',
            'description' => 'Oda za mauzo na ununuzi, uhamisho, bidhaa zilizotupwa na oda za uzalishaji zina mwaka katika namba yake (SO-260412). Chagua kinachotokea kila Januari. Namba zilizokwisha tumika hazibadiliki kamwe.',

            'options' => [
                'restart'              => 'Anza upya kwa 0001 kila Januari',
                'restart-description'  => 'SO-260412 mwaka huu, SO-270001 mwaka ujao.',
                'continue'             => 'Endelea kuhesabu',
                'continue-description' => 'SO-260412 mwaka huu, SO-270413 mwaka ujao.',
            ],

            'notification' => 'Namba za oda zimehifadhiwa.',
            'refused'      => 'Huwezi kubadilisha namba za kampuni hii.',
        ],
    ],
];
