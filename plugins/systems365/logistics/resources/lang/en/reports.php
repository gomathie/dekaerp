<?php

$dateFilters = [
    'from'    => 'From',
    'until'   => 'Until',
    'between' => 'From :from to :until',
    'since'   => 'From :from',
    'up-to'   => 'Up to :until',
];

/*
 * Vehicle and driver trip history are the same table with a different filter in
 * front, so they share their column and filter labels rather than keeping two
 * copies to drift apart. TripHistoryExporter labels its file from the
 * vehicle-trips keys whichever page it was started from, which is only correct
 * while the two sets are identical - keep them so.
 */
$tripColumns = [
    'reference' => 'Trip',
    'vehicle'   => 'Vehicle',
    'driver'    => 'Driver',
    'state'     => 'Status',
    'started'   => 'Started',
    'ended'     => 'Ended',
    'shipments' => 'Shipments',
    'distance'  => 'Distance',
];

$tripFilters = $dateFilters + [
    'vehicle' => 'Vehicle',
    'driver'  => 'Driver',
    'state'   => 'Status',
];

return [
    'export'          => 'Export',
    'export-complete' => 'Exported :count rows.',

    'shipment-register' => [
        'title'  => 'Shipment register',
        'export' => 'Export to Excel',

        'columns' => [
            'reference'   => 'Shipment',
            'customer'    => 'Customer',
            'state'       => 'Status',
            'origin'      => 'From',
            'destination' => 'To',
            'expected'    => 'Expected',
            'delivered'   => 'Delivered',
            'company'     => 'Company',
        ],

        'filters' => $dateFilters + [
            'state'    => 'Status',
            'customer' => 'Customer',
        ],
    ],

    'delivery-performance' => [
        'title'      => 'Delivery performance',
        'subheading' => 'Measured against the expected delivery date. Shipments with no expected date are not scored.',
        'export'     => 'Export to Excel',

        'columns' => [
            'reference' => 'Shipment',
            'customer'  => 'Customer',
            'expected'  => 'Expected',
            'delivered' => 'Delivered',
            'outcome'   => 'Outcome',
            'delay'     => 'Late by',
        ],

        'outcomes' => [
            'on-time'      => 'On time',
            'late'         => 'Late',
            'failed'       => 'Failed',
            'overdue'      => 'Overdue',
            'pending'      => 'In progress',
            'not-measured' => 'No date promised',
        ],

        'filters' => $dateFilters + [
            'customer'    => 'Customer',
            'late-only'   => 'Late only',
            'failed-only' => 'Failed only',
        ],
    ],

    'profitability' => [
        'title'      => 'Shipment profitability',
        'subheading' => 'Billable charges against approved costs, each in the shipment’s own currency. Draft costs are not counted.',
        'export'     => 'Export to Excel',

        'columns' => [
            'reference' => 'Shipment',
            'customer'  => 'Customer',
            'revenue'   => 'Revenue',
            'costs'     => 'Costs',
            'margin'    => 'Margin',
            'currency'  => 'Currency',
        ],

        'filters' => $dateFilters + [
            'customer'     => 'Customer',
            'loss-making'  => 'Loss-making only',
        ],
    ],

    'vehicle-trips' => [
        'title'   => 'Vehicle trip history',
        'export'  => 'Export to Excel',
        'columns' => $tripColumns,
        'filters' => $tripFilters,
    ],

    'driver-trips' => [
        'title'   => 'Driver trip history',
        'export'  => 'Export to Excel',
        'columns' => $tripColumns,
        'filters' => $tripFilters,
    ],

    'fleet-utilisation' => [
        'title'        => 'Fleet utilisation',
        'subheading'   => 'Per vehicle for the chosen period, or the last 30 days when no dates are chosen. Each figure says where it comes from; missing data shows as not measured, never as 0.',
        'fleet-total'  => 'Whole fleet',
        'period'       => ':from to :until',
        'not-measured' => 'Not measured',
        'filters'      => $dateFilters + [
            'vehicle-type' => 'Vehicle type',
        ],

        'columns' => [
            'vehicle'         => 'Vehicle',
            'availability'    => 'Availability',
            'utilisation'     => 'Utilisation',
            'load_factor'     => 'Load factor',
            'empty_running'   => 'Empty running',
            'productive_time' => 'Productive time',
            'on_time'         => 'On time',
            'trips'           => 'Trips',
            'km'              => 'Km',
        ],

        'sources' => [
            'none'            => 'Not measured',
            'availability'    => 'Off-the-road records',
            'utilisation'     => ':deployed of :available days with a trip',
            'load-factor'     => 'Shipment weight or volume',
            'empty-running'   => 'Estimated from odometer gaps',
            'productive-time' => 'Trip times, estimated',
            'on-time'         => ':count deliveries with a promised date',
            'trips'           => 'Started in the period',
            'km'              => 'Odometer',
            'km-partly'       => 'Odometer; :count trips not measured',
        ],
    ],
];
