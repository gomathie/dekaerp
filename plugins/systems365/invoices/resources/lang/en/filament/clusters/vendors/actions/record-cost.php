<?php

return [
    'label'       => 'Record a cost',
    'heading'     => 'Record a cost',
    'description' => 'Two questions, and the right form opens. What matters is when you pay, not who supplied it.',
    'submit'      => 'Open the form',

    'kind' => [
        'label'   => 'What is it?',
        'stock'   => 'Goods for stock',
        'service' => 'A service or running cost',
        'hint'    => 'Goods you sell or keep in the store go on a bill, so they reach stock. Electricity, rent, fuel, repairs and airtime are running costs.',
    ],

    'paid' => [
        'label' => 'Have you paid it already?',
        'yes'   => 'Yes, already paid',
        'no'    => 'No, we pay later',
        'hint'  => 'Paid: an expense, booked at once. Not paid: a bill, shown as owed until you pay it.',
    ],
];
