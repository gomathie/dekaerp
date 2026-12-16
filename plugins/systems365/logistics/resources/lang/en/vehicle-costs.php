<?php

return [
    'document-check' => [
        'warn'  => 'Warn and let the trip leave',
        'block' => 'Refuse the dispatch',
    ],

    'expense' => [
        'fuel'     => 'Fuel: :litres L at :station',
        'service'  => 'Service: :description',
        'contract' => ':type :number, period from :period',
    ],

    'errors' => [
        'no-category' => 'There is no active expense category with the code :code, so this cost cannot be booked. Add one under Logistics > Configuration > Expense categories.',
    ],

    'trip' => [
        'section'        => 'Fuel and emissions',
        'litres'         => 'Fuel bought on this trip (L)',
        'co2'            => 'CO2 from that fuel',
        'odometer-lower' => 'The start reading :reading km is lower than the vehicle’s :last km on :date. Check the odometer figures.',
    ],

    'report' => [
        'title'        => 'Vehicle costs',
        'subheading'   => 'Approved and billed costs per vehicle for the chosen period, or the last 30 days, against the revenue of the shipments it carried. Amounts are added up as recorded, without currency conversion.',
        'not-measured' => 'Not measured',
        'columns'      => [
            'vehicle'        => 'Vehicle',
            'fuel'           => 'Fuel',
            'services'       => 'Services',
            'contracts'      => 'Contracts',
            'subcontracting' => 'Subcontracting',
            'other'          => 'Other',
            'total'          => 'Total cost',
            'revenue'        => 'Revenue',
            'km'             => 'Km',
            'cost_per_km'    => 'Cost per km',
            'co2'            => 'CO2',
            'consumption'    => 'Fuel (L/100 km)',
        ],
        'filters' => [
            'vehicle-type' => 'Vehicle type',
        ],
    ],
];
