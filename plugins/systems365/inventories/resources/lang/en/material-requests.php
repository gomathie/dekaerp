<?php

return [
    'errors' => [
        'locked'                 => 'This request has already been sent. Its lines can no longer change.',
        'not-draft'              => 'Only a draft request can be sent for approval.',
        'not-submitted'          => 'Only a request that is waiting for approval can be decided.',
        'not-allowed'            => 'You are not allowed to do this.',
        'other-company'          => 'This request belongs to another company.',
        'missing'                => 'This request no longer exists.',
        'cannot-cancel'          => 'A fulfilled request stays as it is. Cancel the transfer or the purchase order instead.',
        'reason-required'        => 'A refusal needs a reason.',
        'warehouse'              => 'Choose a warehouse of this company.',
        'location'               => 'Choose an internal location outside this warehouse’s stock.',
        'no-lines'               => 'Add at least one product.',
        'product'                => 'Each line needs a product of this company.',
        'quantity'               => 'Each line needs a quantity above zero.',
        'no-internal-type'       => 'This warehouse has no internal transfer type, so the stock cannot be moved.',
        'vendor'                 => 'Choose a vendor of this company.',
        'vendor-required'        => 'Choose the vendor for the purchase order.',
        'purchases-unavailable'  => 'Purchases is not available for this company, so the shortfall cannot be ordered.',
        'cannot-order'           => 'You are not allowed to create a purchase order.',
        'no-receipt-type'        => 'This warehouse has no receipt type, so a purchase order cannot be prepared.',
        'no-currency'            => 'This company has no currency, so a purchase order cannot be prepared.',
    ],
];
