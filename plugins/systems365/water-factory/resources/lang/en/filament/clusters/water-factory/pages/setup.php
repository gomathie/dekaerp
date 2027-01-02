<?php

return [
    'navigation' => [
        'title' => 'Setup',
    ],

    'title' => 'Setup',

    'sections' => [
        'products'             => 'Starter products',
        'products-description' => 'Creates the sachet bag, film in kg, packing bag and label for this company. Running it again does not add a second copy.',
    ],

    'products' => [
        'sachet'  => 'Finished bags',
        'film'    => 'Film',
        'packing' => 'Packing',
        'label'   => 'Labels',
    ],

    'fields' => [
        'sachet-price'    => 'Selling price of one bag',
        'film-cost'       => 'Cost of 1 kg of film',
        'packing-cost'    => 'Cost of one packing bag',
        'label-cost'      => 'Cost of one label',
        'film-kg-per-bag' => 'Film per bag (kg)',
        'packing-per-bag' => 'Packing bags per bag',
        'labels-per-bag'  => 'Labels per bag',
    ],

    'actions' => [
        'create' => [
            'label'        => 'Create starter products',
            'heading'      => 'Create the starter products for this company?',
            'description'  => 'Adds the sachet bag, film, packing bag and label if they are not already there. It also makes the bag recipe and fills any price you give that is still empty.',
            'notification' => 'Starter products are ready',
        ],
    ],
];
