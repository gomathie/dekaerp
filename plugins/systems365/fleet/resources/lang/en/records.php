<?php

return [
    'navigation' => [
        'documents' => 'Documents',
        'fuel'      => 'Fuel log',
        'services'  => 'Services log',
    ],

    'models' => [
        'document'      => 'Document',
        'fuel-entry'    => 'Fuel entry',
        'service-entry' => 'Service entry',
    ],

    'fields' => [
        'subject'           => 'For',
        'subject-vehicle'   => 'Vehicle',
        'subject-driver'    => 'Driver',
        'vehicle'           => 'Vehicle',
        'driver'            => 'Driver',
        'type'              => 'Type',
        'number'            => 'Number',
        'issued-at'         => 'Issued or starts',
        'expires-at'        => 'Expires or ends',
        'expires-at-helper' => 'Leave empty if it does not expire.',
        'file'              => 'Scan or photo',
        'open-file'         => 'Open',
        'notes'             => 'Notes',
        'contract'          => 'Contract cost',
        'contract-helper'   => 'For a lease, rental or insurance paid every month or year. Where the company uses Logistics, each period is booked as an expense on the vehicle.',
        'recurring-amount'  => 'Amount per period',
        'period'            => 'Every',
        'company'           => 'Company',
        'filled-at'         => 'Filled at',
        'fuel-type'         => 'Fuel',
        'litres'            => 'Litres',
        'amount'            => 'Amount paid',
        'odometer'          => 'Odometer (km)',
        'odometer-helper'   => 'The reading on the dashboard. It cannot be lower than the last reading.',
        'station'           => 'Station',
        'receipt'           => 'Receipt',
        'co2'               => 'CO2 (kg)',
        'consumption'       => 'L/100 km',
        'consumption-help'  => 'Litres put in since the last fill-up with an odometer reading, per 100 km. Exact when both fill-ups were full tanks.',
        'expense'           => 'Booked as expense',
        'serviced-at'       => 'Date',
        'description'       => 'Work done',
        'vendor'            => 'Garage',
        'started-at'        => 'From',
        'ended-at'          => 'Until',
        'planned'           => 'Planned',
        'trip'              => 'Trip',
    ],

    'status' => [
        'expired'   => 'Expired',
        'expiring'  => 'Expiring soon',
        'valid'     => 'Valid',
        'no-expiry' => 'Does not expire',
    ],

    'filters' => [
        'attention' => 'Needs attention',
    ],

    'widget' => [
        'expired'              => 'Expired documents',
        'expired-description'  => 'Not yet replaced by a newer one',
        'expiring'             => 'Expiring soon',
        'expiring-description' => 'Inside the alert window in Fleet settings',
        'missing'              => 'Nothing on file',
        'missing-description'  => 'Active vehicles and drivers with no document',
    ],

    'overview' => [
        'expired'  => '{1} :count vehicle or driver document expired|[2,*] :count vehicle or driver documents expired',
        'expiring' => '{1} :count vehicle or driver document expiring soon|[2,*] :count vehicle or driver documents expiring soon',
    ],

    'checker' => [
        'expired'  => ':subject: :type expired on :date.',
        'expiring' => ':subject: :type expires on :date.',
        'vehicle'  => 'Vehicle :name',
        'driver'   => 'Driver :name',
    ],

    'assignments' => [
        'title'       => 'Drivers',
        'current'     => 'Driver now',
        'nobody'      => 'Nobody assigned',
        'assign'      => 'Assign driver',
        'plan'        => 'Plan a driver',
        'from'        => 'Takes over from',
        'start'       => 'Start now',
        'end'         => 'End',
        'planned'     => 'Planned',
        'on-the-road' => 'Still driving',
        'saved'       => 'Driver history saved',
    ],

    'odometer' => [
        'title'   => 'Odometer and driver',
        'empty'   => 'No odometer readings yet.',
        'at'      => 'When',
        'source'  => 'From',
        'sources' => [
            'fuel'    => 'Fuel',
            'service' => 'Service',
            'booking' => 'Booking',
            'trip'    => 'Trip',
        ],
    ],

    'settings' => [
        'section'           => 'Documents',
        'alert-days'        => 'Warn before expiry (days)',
        'alert-days-helper' => 'A document expiring within this many days shows as expiring soon.',
    ],

    'errors' => [
        'document-one-subject'          => 'Choose one vehicle or one driver for this document.',
        'document-type-mismatch'        => 'This type of document does not belong to that vehicle or driver.',
        'document-expires-before-issue' => 'The expiry date cannot be before the issue date.',
        'contract-not-allowed'          => 'You may not set or change contract amounts.',
        'contract-amount'               => 'The amount per period must be more than zero.',
        'contract-period'               => 'Choose how often the contract is paid.',
        'file-type'                     => 'Upload a PDF, JPEG, PNG or WebP file of at most 10 MB.',
        'assignment-open'               => ':driver is still driving this vehicle. End that first.',
        'assignment-ends-before-start'  => 'The end cannot be before the start.',
        'assignment-future'             => 'That time is in the future. Use Plan a driver for a future driver.',
        'other-company'                 => 'That record belongs to a company you do not work in.',
        'vehicle-required'              => 'Choose a vehicle first.',
        'fuel-type'                     => 'Choose the fuel.',
        'service-description'           => 'Describe the work done.',
        'date-in-future'                => 'The date cannot be in the future.',
        'number'                        => 'Enter a number of at least :min.',
        'odometer-invalid'              => 'Enter a valid odometer reading in km.',
        'odometer-lower'                => 'The odometer reading :reading km is lower than the last reading, :last km on :date (:source). Check the number.',
        'cost-has-expense'              => 'This entry is booked as a Logistics expense, so it cannot be deleted here.',
    ],

    'enums' => [
        'document-type' => [
            'insurance'      => 'Insurance',
            'roadworthiness' => 'Roadworthiness',
            'permit'         => 'Permit',
            'contract'       => 'Lease or rental contract',
            'other'          => 'Other',
            'licence'        => 'Driving licence',
            'medical'        => 'Medical certificate',
        ],
        'contract-period' => [
            'monthly' => 'Month',
            'yearly'  => 'Year',
        ],
        'fuel-type' => [
            'diesel' => 'Diesel',
            'petrol' => 'Petrol',
            'lpg'    => 'LPG',
        ],
    ],
];
