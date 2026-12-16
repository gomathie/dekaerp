<?php

return [
    'opened-at-cutover' => 'Opened at cutover (imported), already :state.',

    'errors' => [
        'finished'             => 'Row :row: the job is finished or cancelled. Only work still running moves over.',
        'unknown-state'        => 'Row :row: ":state" is not a state an open job can be in (:states).',
        'unknown-customer'     => 'Row :row: no contact named ":customer" was found in this company.',
        'ambiguous-customer'   => 'Row :row: several contacts match ":customer". Use their reference instead.',
        'duplicate'            => 'Row :row: an opening shipment with reference :reference already exists for this customer.',
        'unknown-service-type' => 'Row :row: no service type named ":type" was found.',
    ],
];
