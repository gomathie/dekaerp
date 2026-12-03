<?php

return [
    'pick-list' => [
        'empty' => 'This batch has no lines to pick.',
    ],
    'errors' => [
        'membership-locked'  => 'Deliveries can only be added while the batch is a draft.',
        'not-draft'          => 'Only a draft batch can be started.',
        'not-started'        => 'Start the batch before validating it.',
        'empty'              => 'Add at least one delivery.',
        'delivery-forbidden' => 'You are not allowed to validate this delivery.',
        'not-ready'          => 'This delivery is no longer ready to validate.',
        'cannot-cancel'      => 'This batch can no longer be cancelled.',
        'already-validated'  => 'A delivery in this batch is already validated, so the batch cannot be cancelled.',
        'not-eligible'       => 'Only a ready delivery from this warehouse can join the batch.',
        'already-batched'    => 'This delivery is already in an open batch.',
        'missing'            => 'This batch no longer exists.',
        'not-allowed'        => 'You are not allowed to do this.',
        'other-company'      => 'This batch belongs to another company.',
    ],
];
