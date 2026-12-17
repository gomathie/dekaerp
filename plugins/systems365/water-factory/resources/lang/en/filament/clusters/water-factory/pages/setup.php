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

    'actions' => [
        'create' => [
            'label'        => 'Create starter products',
            'heading'      => 'Create the starter products for this company?',
            'description'  => 'Adds the sachet bag, film, packing bag and label if they are not already there.',
            'notification' => 'Starter products are ready',
        ],
    ],
];
