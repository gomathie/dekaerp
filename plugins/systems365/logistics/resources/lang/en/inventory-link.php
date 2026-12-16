<?php

return [
    'actions' => [
        'from-delivery' => [
            'label'        => 'From a delivery',
            'notification' => 'Shipment created from the delivery.',
        ],
        'trip-from-deliveries' => [
            'label'        => 'Trip from deliveries',
            'notification' => 'Trip created with the chosen deliveries.',
        ],
        'add-deliveries' => [
            'label'        => 'Add deliveries',
            'notification' => 'Deliveries added to the trip.',
        ],
    ],

    'fields' => [
        'delivery'        => 'Delivery',
        'deliveries'      => 'Deliveries',
        'deliveries-help' => 'Deliveries that are ready or done and not yet on a shipment.',
    ],

    'columns' => [
        'loading-order' => 'Loading order',
    ],

    'refused'        => 'This could not be done',
    'event-note'     => 'Created from delivery :delivery.',
    'delivered-note' => 'Shipment :shipment was delivered on :date.',

    'refusals' => [
        'not-found'          => 'That delivery was not found.',
        'not-a-delivery'     => 'That operation is not a delivery to a customer.',
        'not-ready'          => 'Delivery :delivery is :state. Only a ready or done delivery can be shipped.',
        'already-shipped'    => 'Delivery :delivery is already on shipment :shipment.',
        'no-customer'        => 'Delivery :delivery has no customer.',
        'none-chosen'        => 'Choose at least one delivery.',
        'other-company'      => 'Delivery :delivery belongs to another company.',
        'trip-closed'        => 'Trip :trip has left already. Deliveries can only be added to a planned or assigned trip.',
        'crew-other-company' => 'The vehicle, trailer and driver must belong to the trip\'s company.',
    ],
];
