<?php

return [
    'verify' => 'Verify Mobile Money',
    'errors' => [
        'no-cash-journal'     => 'This company has no cash journal.',
        'no-momo-journal'     => 'This company has no Mobile Money journal.',
        'no-general-journal'  => 'This company has no general journal.',
        'no-receivable'       => 'This company has no receivable account for the driver shortage.',
        'reference-required'  => 'Enter the Mobile Money reference.',
        'reference-used'      => 'This Mobile Money reference is already verified in this company.',
        'not-pending'         => 'Only a pending Mobile Money payment can be verified.',
        'not-allowed'         => 'You cannot verify Mobile Money.',
        'other-company'       => 'That record belongs to another company.',
        'invoice-missing'     => 'The invoice for this payment is missing.',
        'payment-not-found'   => 'The payment could not be matched to this collection. Nothing was recorded; try again.',
        'pending-not-posted'  => 'A pending Mobile Money payment cannot be confirmed until a cashier verifies it.',
    ],
];
