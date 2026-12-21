<?php

return [
    'model'      => 'Factory day',
    'navigation' => [
        'title' => 'Factory days',
    ],
    'columns' => [
        'date'          => 'Day',
        'opening'       => 'Opening',
        'produced'      => 'Produced',
        'loaded-gate'   => 'Loaded at the gate',
        'loaded-trucks' => 'Loaded on trucks',
        'expected'      => 'Expected on the floor',
        'counted'       => 'Counted on the floor',
        'variance'      => 'Difference',
    ],
    'actions' => [
        'close' => [
            'label'        => 'Close the day',
            'figures'      => 'The day so far',
            'notification' => 'Day closed.',
            'difference'   => 'Day closed. The count differs by :variance bags; it is on the differences list.',
        ],
    ],
];
