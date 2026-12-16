<?php

return [
    'actions' => [
        'from-delivery' => [
            'label'        => 'Desde una entrega',
            'notification' => 'Envío creado desde la entrega.',
        ],
        'trip-from-deliveries' => [
            'label'        => 'Viaje desde entregas',
            'notification' => 'Viaje creado con las entregas elegidas.',
        ],
        'add-deliveries' => [
            'label'        => 'Añadir entregas',
            'notification' => 'Entregas añadidas al viaje.',
        ],
    ],

    'fields' => [
        'delivery'        => 'Entrega',
        'deliveries'      => 'Entregas',
        'deliveries-help' => 'Entregas listas o hechas que aún no están en un envío.',
    ],

    'columns' => [
        'loading-order' => 'Orden de carga',
    ],

    'refused'        => 'No se pudo hacer',
    'event-note'     => 'Creado desde la entrega :delivery.',
    'delivered-note' => 'El envío :shipment se entregó el :date.',

    'refusals' => [
        'not-found'          => 'No se encontró esa entrega.',
        'not-a-delivery'     => 'Esa operación no es una entrega a un cliente.',
        'not-ready'          => 'La entrega :delivery está :state. Solo una entrega lista o hecha puede enviarse.',
        'already-shipped'    => 'La entrega :delivery ya está en el envío :shipment.',
        'no-customer'        => 'La entrega :delivery no tiene cliente.',
        'none-chosen'        => 'Elija al menos una entrega.',
        'other-company'      => 'La entrega :delivery pertenece a otra empresa.',
        'trip-closed'        => 'El viaje :trip ya salió. Solo se pueden añadir entregas a un viaje planificado o asignado.',
        'crew-other-company' => 'El vehículo, el remolque y el conductor deben pertenecer a la empresa del viaje.',
    ],
];
