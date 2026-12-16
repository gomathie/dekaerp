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
        'telematics-api-version'            => 'Versión de la API de PILOT',
        'telematics-api-version-helper'     => 'Las cuentas de PILOT usan la v2 hasta ahora. Elija la v3 solo si PILOT le dio acceso a la v3.',
        'telematics-pilot-link'             => 'Enlace de PILOT',
        'telematics-pilot-link-helper'      => 'La dirección que abre para iniciar sesión en PILOT, por ejemplo https://pilot-gps.africa. Solo se aceptan los servidores de PILOT.',
        'telematics-account'                => 'Cuenta',
        'telematics-token'                  => 'Token de acceso',
        'telematics-token-helper'           => 'Cree en Wialon un token solo con permisos de consulta y seguimiento en línea, mejor para un usuario aparte. Nunca entregue un token con acceso completo.',
        'telematics-plate-field'            => 'Campo de la matrícula',
        'telematics-plate-field-helper'     => 'El nombre del campo de perfil de Wialon que guarda la matrícula. Déjelo vacío para registration_plate.',
        'telematics-allow-http'             => 'Permitir HTTP sin cifrar',
        'telematics-allow-http-helper'      => 'Atención: sin HTTPS el nombre de la cuenta y el código de acceso viajan sin cifrar. Actívelo solo si la plataforma no responde por HTTPS.',
        'telematics-last-run'               => 'Última sincronización GPS',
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
            'label'        => 'Sincronizar ahora',
            'heading'      => '¿Traer vehículos y posiciones desde la plataforma GPS?',
            'description'  => 'Los vehículos de la plataforma se crean o actualizan en la flota de esta empresa y se guardan sus últimas posiciones. Un vehículo que vino de la plataforma y ya no está se desactiva, nunca se borra. Los vehículos ingresados a mano no se tocan.',
            'notification' => ':created creados, :updated actualizados, :skipped omitidos, :missing ya no listados (sin cambios), :positions posiciones guardadas.',
            'error'        => 'La sincronización GPS falló',
        ],
    ],

    'notifications' => [
        'saved'              => 'Ajustes guardados',
        'connection-failed'  => 'No guardado: la conexión GPS no pasó la prueba',
        'connection-refused' => 'La plataforma rechazó el inicio de sesión. Revise la cuenta y la contraseña.',
    ],

    'last-run' => [
        'never'   => 'Aún sin sincronizar',
        'running' => 'En curso desde :time',
        'done'    => 'Terminada :time',
        'failed'  => 'Falló :time: :message',
    ],
];
