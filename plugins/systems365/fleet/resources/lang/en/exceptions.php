<?php

return [
    'not-enabled'           => 'Fleet is not switched on for company #:company. An administrator can switch it on under Fleet > Configuration > Settings.',
    'logistics-needs-fleet' => 'Fleet cannot be switched off while Logistics is on for this company: trips use its vehicles and drivers. Switch Logistics off first.',

    'downtime-reason-required'   => 'Choose why the vehicle is off the road.',
    'downtime-starts-in-future'  => 'An off-the-road period cannot start in the future.',
    'downtime-already-open'      => 'This vehicle is already off the road. Put it back in service first.',
    'downtime-overlaps'          => 'This start falls inside an earlier off-the-road period of this vehicle.',
    'downtime-ends-in-future'    => 'A vehicle cannot be back in service in the future.',
    'downtime-not-open'          => 'This vehicle is not off the road.',
    'downtime-ends-before-start' => 'The vehicle went off the road on :start, so it cannot be back in service before then.',
    'downtime-other-company'     => 'This vehicle belongs to a company you are not a member of.',
];
