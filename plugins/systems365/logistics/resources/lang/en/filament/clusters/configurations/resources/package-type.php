<?php

return [
    'navigation' => [
        'title' => 'Package Types',
    ],

    'fields' => [
        'template'          => 'One package',
        'length'            => 'Length',
        'width'             => 'Width',
        'height'            => 'Height',
        'weight'            => 'Weight',
        'max-weight'        => 'Maximum weight',
        'max-weight-helper' => 'A cargo line heavier than this per package is flagged. It is still saved.',
    ],

    'columns' => [
        'size'       => 'Size',
        'max-weight' => 'Max. weight',
    ],
];
