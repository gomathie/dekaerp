<?php

return [
    'navigation' => [
        'title' => 'Categories',
        'group' => 'Products',
    ],

    'form' => [
        'sections' => [
            'inventory' => [
                'title' => 'Inventory',

                'fieldsets' => [
                    'logistics' => [
                        'title' => 'Logistics',

                        'fields' => [
                            'routes' => 'Routes',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'infolist' => [
        'sections' => [
            'inventory' => [
                'title' => 'Inventory',

                'subsections' => [
                    'logistics' => [
                        'title' => 'Logistics',

                        'entries' => [
                            'routes'     => 'Warehouse Routes',
                            'route_name' => 'Route Name',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'costing' => [
        'title'       => 'Costing',
        'cost-method' => 'Costing method',
        'inherited'   => 'Same as the parent category (average cost if none is set)',
        'help'        => 'Used when the company records stock value as goods move. A change applies from the next stock movement: stock on hand becomes the first batch at its current average cost.',

        'methods' => [
            'average' => 'Average cost',
            'fifo'    => 'First in, first out (FIFO)',
        ],
    ],
];
