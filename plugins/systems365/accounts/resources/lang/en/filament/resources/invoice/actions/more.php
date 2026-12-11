<?php

return [
    'menu' => 'More',

    'clone' => [
        'label'             => 'Clone',
        'heading'           => 'Clone this invoice?',
        'description'       => 'A new draft invoice is made with the same customer and lines, dated today at today\'s exchange rate. Nothing is posted.',
        'done'              => 'Draft invoice created. Check it and confirm when ready.',
        'refused'           => 'You cannot create invoices in this invoice\'s company.',
        'archived-customer' => 'This customer was archived. Restore the customer before cloning the invoice.',
        'history'           => 'Created as a copy of :number.',
    ],
];
