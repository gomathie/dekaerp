<?php

return [
    'title'       => 'Business type',
    'question'    => 'What does your company make?',
    'description' => 'Choosing what your company makes sets up the screens it needs. Choosing something else later switches nothing off.',
    'current'     => 'Your company makes',
    'actions'     => [
        'choose' => [
            'label'        => 'Change',
            'helper'       => 'Types your plan does not include are greyed out. Ask DEKA support to add them.',
            'notification' => 'Saved.',
        ],
    ],
    'types' => [
        'other' => 'Something else',
    ],
    'errors' => [
        'other-company' => 'You can only change your own company.',
        'not-allowed'   => 'You cannot do this.',
        'unknown'       => 'Choose one of the listed types.',
        'not-in-plan'   => 'Your plan does not include this. Ask DEKA support to add it.',
    ],
];
