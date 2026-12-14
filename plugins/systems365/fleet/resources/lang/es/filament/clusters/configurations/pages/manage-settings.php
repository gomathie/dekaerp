<?php

return [
    'navigation' => [
        'title' => 'Ajustes',
    ],

    'title'      => 'Ajustes de la flota',
    'subheading' => 'Ajustes de :company. La flota se activa y desactiva por empresa.',
    'no-company' => 'Elija primero una empresa: los ajustes de la flota son propios de cada empresa.',

    'sections' => [
        'bookings'                 => 'Reservas',
        'status'                   => 'Estado',
        'integrations'             => 'Seguimiento GPS',
        'integrations-description' => 'Conecte su plataforma de seguimiento GPS para importar sus vehículos y su última posición.',
    ],

    'status' => [
        'enabled'  => 'La flota está activada para esta empresa',
        'disabled' => 'La flota está desactivada para esta empresa',
    ],

    'fields' => [
        'booking-auto-approve-hours'        => 'Aprobar al instante hasta (horas)',
        'booking-auto-approve-hours-helper' => 'Déjelo vacío para enviar cada reserva a un aprobador. Una reserva de un vehículo concreto de esta duración o menos se aprueba al instante.',
        'booking-max-hours'                 => 'Reserva más larga (horas)',
        'booking-max-hours-helper'          => 'Déjelo vacío para no poner límite.',
        'booking-no-show-minutes'           => 'No utilizada después de (minutos)',
        'booking-no-show-minutes-helper'    => 'Una reserva no recogida este tiempo después de su inicio se libera.',
        'booking-sms'                       => 'SMS de reservas',
        'booking-sms-helper'                => 'Se envían solo por el proveedor de SMS propio de la empresa (página de la empresa › Correo y SMS), al móvil de la ficha del empleado.',
        'telematics-provider'               => 'Plataforma GPS',
        'telematics-provider-helper'        => 'La plataforma de seguimiento GPS que usa esta empresa. Déjelo vacío si no usa ninguna.',
        'telematics-server'                 => 'URL del servidor',
        'telematics-server-helper'          => 'La dirección de su plataforma GPS.',
        'telematics-node'                   => 'Nodo',
        'telematics-node-helper'            => 'Solo PILOT. Deje 1 salvo que su cuenta use otro nodo.',
        'telematics-username'               => 'Usuario',
        'telematics-password'               => 'Contraseña',
    ],

    'actions' => [
        'save' => 'Guardar',

        'enable' => [
            'label'        => 'Activar la flota',
            'heading'      => '¿Activar la flota para esta empresa?',
            'description'  => 'Los vehículos y conductores quedan disponibles para los usuarios de esta empresa con permisos de Flota.',
            'notification' => 'Flota activada',
        ],

        'disable' => [
            'label'        => 'Desactivar la flota',
            'heading'      => '¿Desactivar la flota para esta empresa?',
            'description'  => 'La flota se oculta y no se pueden añadir vehículos ni conductores. Los datos se conservan y al reactivarla se restablece el acceso.',
            'notification' => 'Flota desactivada',
        ],

        'telematics-sync' => [
            'label'        => 'Sincronizar vehículos de PILOT',
            'heading'      => '¿Importar vehículos desde PILOT?',
            'description'  => 'Los vehículos encontrados en PILOT se crean o actualizan en la flota de esta empresa. Los que no están en PILOT no se modifican.',
            'notification' => ':created creados, :updated actualizados, :skipped omitidos.',
            'error'        => 'La sincronización con PILOT falló',
        ],
    ],

    'notifications' => [
        'saved' => 'Ajustes guardados',
    ],
];
