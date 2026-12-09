<?php

return [
    'header-actions' => [
        'create' => [
            'label' => 'New Sequence',

            'notification' => [
                'title' => 'Sequence created',
                'body'  => 'The sequence has been created successfully.',
            ],
        ],

        'restart' => [
            'label'       => 'Order numbering',
            'heading'     => 'Order and transfer numbers',
            'description' => 'Sales and purchase orders, transfers, scrap and manufacturing orders carry the year in their number (SO-260412). Choose what happens each January. Numbers already used never change.',

            'options' => [
                'restart'              => 'Start again at 0001 each January',
                'restart-description'  => 'SO-260412 this year, SO-270001 next year.',
                'continue'             => 'Keep counting',
                'continue-description' => 'SO-260412 this year, SO-270413 next year.',
            ],

            'notification' => 'Order numbering saved.',
            'refused'      => 'You may not change this company\'s numbering.',
        ],
    ],
];
