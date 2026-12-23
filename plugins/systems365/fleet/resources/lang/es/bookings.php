<?php

return [
    'navigation' => [
        'title' => 'Reservas de vehículos',
    ],
    'empty' => [
        'heading'     => 'Todavía no hay reservas de vehículos',
        'description' => 'Reserve un vehículo y aparecerá aquí.',
    ],
    'table' => [
        'vehicle'       => 'Vehículo',
        'requester'     => 'Pedida por',
        'driver'        => 'Conductor',
        'driver-needed' => 'Necesita conductor',
        'starts-at'     => 'Desde',
        'ends-at'       => 'Hasta',
        'purpose'       => 'Uso',
        'state'         => 'Estado',
        'distance'      => 'Distancia',
        'damage'        => 'Daño',
    ],
    'notices' => [
        'requested' => [
            'title' => 'Reserva de vehículo por revisar',
            'body'  => ':requester pide :vehicle desde :from hasta :until.',
        ],
        'approved' => [
            'title' => 'Reserva de vehículo aprobada',
            'body'  => 'Su reserva de :vehicle desde :from hasta :until está aprobada.',
        ],
        'refused' => [
            'title' => 'Reserva de vehículo rechazada',
            'body'  => 'Su reserva de :vehicle desde :from hasta :until fue rechazada.',
        ],
        'cancelled' => [
            'title' => 'Reserva de vehículo cancelada',
            'body'  => 'Su reserva de :vehicle desde :from hasta :until fue cancelada.',
        ],
        'no-show' => [
            'title' => 'Reserva de vehículo no utilizada',
            'body'  => 'Su reserva de :vehicle desde el :from no se recogió y se ha liberado.',
        ],
        'late' => [
            'title' => 'Vehículo no devuelto a tiempo',
            'body'  => ':vehicle, reservado por :requester hasta el :until, no se ha devuelto.',
        ],
        'rescheduled' => [
            'title' => 'Reserva de vehículo movida',
            'body'  => 'Su reserva de :vehicle ahora va del :from al :until.',
        ],
        'damaged' => [
            'title' => 'Daño de vehículo informado',
            'body'  => ':requester informó un daño en :vehicle al devolverlo.',
        ],
        'driver-assigned' => [
            'title' => 'Conductor asignado a una reserva de vehículo',
            'body'  => 'Usted conduce a :requester en :vehicle desde :from hasta :until.',
        ],
    ],
    'form' => [
        'fields' => [
            'starts-at'           => 'Desde',
            'ends-at'             => 'Hasta',
            'purpose'             => 'Motivo',
            'destination'         => 'Destino',
            'reason'              => 'Razón',
            'needs-driver'        => 'Necesito un conductor',
            'needs-driver-helper' => 'Déjelo desactivado si va a conducir. Necesita un permiso válido; si la empresa lleva un registro de conductores, se comprueba el suyo.',
            'passengers'          => 'Pasajeros',
            'vehicle'             => 'Vehículo',
            'vehicle-helper'      => 'Solo se muestran los vehículos libres durante todo el periodo.',
            'vehicle-none'        => 'Elija primero las fechas. Si no aparece ningún vehículo, ninguno está libre en ese periodo.',
        ],
    ],
    'create' => [
        'title'    => 'Reservar un vehículo',
        'sent'     => 'Solicitud enviada. Se le avisará cuando se decida.',
        'approved' => 'Reserva aprobada.',
    ],
    'tabs' => [
        'mine'   => 'Mis reservas',
        'review' => 'Por revisar',
        'all'    => 'Todas las reservas',
    ],
    'actions' => [
        'approve' => [
            'label'         => 'Aprobar',
            'heading'       => 'Aprobar esta reserva',
            'note'          => 'Nota para quien la pidió (opcional)',
            'driver'        => 'Conductor',
            'driver-helper' => 'Opcional. Solo se listan los conductores libres durante toda la reserva.',
            'done'          => 'Reserva aprobada.',
        ],
        'change-driver' => [
            'label'   => 'Cambiar conductor',
            'heading' => 'Cambiar el conductor',
            'helper'  => 'Déjelo vacío para quitar el conductor. Solo se muestran conductores libres durante toda la reserva.',
            'done'    => 'Conductor actualizado.',
        ],
        'refuse' => [
            'label'   => 'Rechazar',
            'heading' => 'Rechazar esta reserva',
            'reason'  => 'Razón (se envía a quien la pidió)',
            'done'    => 'Reserva rechazada.',
        ],
        'cancel' => [
            'label'   => 'Cancelar reserva',
            'heading' => 'Cancelar esta reserva',
            'reason'  => 'Razón (se envía a quien la pidió)',
            'done'    => 'Reserva cancelada.',
        ],
        'pick-up' => [
            'label'   => 'Recoger',
            'heading' => 'Recoger el vehículo',
            'done'    => 'Vehículo recogido.',
        ],
        'return' => [
            'label'   => 'Devolver',
            'heading' => 'Devolver el vehículo',
            'damage'  => '¿Se dañó algo?',
            'note'    => 'Nota (obligatoria si hay daños)',
            'done'    => 'Vehículo devuelto.',
        ],
        'odometer' => 'Cuentakilómetros',
        'photos'   => 'Fotos',
        'fuel'     => 'Nivel de combustible',
    ],
    'vehicle' => [
        'book' => 'Reservar este vehículo',
        'tab'  => 'Reservas',
    ],
    'maintenance' => [
        'name' => 'Daño informado al devolver :vehicle',
    ],
    'mail' => [
        'open' => 'Abrir las reservas de vehículos',
    ],
    'calendar' => [
        'title' => 'Calendario',
        'list'  => 'Lista',
        'moved' => 'Reserva movida.',
    ],
];
