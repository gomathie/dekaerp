<?php

return [
    'relation' => [
        'title'   => 'Paradas',
        'columns' => [
            'sequence' => 'Orden',
            'type'     => 'Tipo',
            'shipment' => 'Envío',
            'place'    => 'Lugar',
            'distance' => 'Distancia (km)',
            'eta'      => 'Llegada prevista',
            'locked'   => 'Bloqueada',
            'state'    => 'Estado',
        ],
    ],

    'actions' => [
        'planRoute' => [
            'label'        => 'Planificar distancias',
            'heading'      => 'Planificar distancias y horas de llegada',
            'description'  => 'Pide al servidor de rutas la distancia y el tiempo de conducción entre las paradas, en su orden actual.',
            'notification' => 'Distancias y horas de llegada planificadas.',
        ],
        'optimiseRoute' => [
            'label'        => 'Sugerir orden de paradas',
            'heading'      => 'Sugerir un orden más corto',
            'description'  => 'Reordena las paradas no bloqueadas ni visitadas, manteniendo cada recogida antes de su entrega, y luego planifica las distancias.',
            'notification' => 'Paradas reordenadas y planificadas.',
        ],
        'moveUp' => [
            'label'        => 'Subir',
            'notification' => 'Parada subida.',
        ],
        'moveDown' => [
            'label'        => 'Bajar',
            'notification' => 'Parada bajada.',
        ],
        'lock' => [
            'label'        => 'Bloquear',
            'notification' => 'Parada bloqueada en su lugar.',
        ],
        'unlock' => [
            'label'        => 'Desbloquear',
            'notification' => 'Parada desbloqueada.',
        ],
        'editLeg' => [
            'label'         => 'Distancia y posición',
            'distance'      => 'Distancia desde la parada anterior (km)',
            'distance-help' => 'Introducida a mano. La distancia prevista del viaje es la suma de sus paradas.',
            'latitude'      => 'Latitud',
            'longitude'     => 'Longitud',
            'notification'  => 'Parada guardada.',
        ],
    ],

    'refused' => 'No se pudo hacer',

    'fields' => [
        'planned-distance' => 'Distancia prevista (km)',
        'planned-duration' => 'Tiempo de conducción previsto (minutos)',
        'routing-source'   => 'Planificado por',
    ],

    'settings' => [
        'section'         => 'Planificación de rutas',
        'description'     => 'Las paradas siempre pueden ordenarse y medirse a mano. Un servidor de rutas añade distancias previstas, horas de llegada y un orden de paradas sugerido.',
        'provider'        => 'Planificación de rutas',
        'osrm-url'        => 'Dirección del servidor de rutas',
        'osrm-url-help'   => 'Dirección HTTPS de su propio servidor OSRM. Déjela vacía para usar el servidor de la plataforma, si lo hay.',
        'platform-server' => 'Se usa el servidor de rutas de la plataforma.',
    ],

    'refusals' => [
        'no-neighbour'            => 'No hay ninguna parada con la que intercambiar en esa dirección.',
        'stop-locked'             => 'Una parada bloqueada no se puede mover. Desbloquéela primero.',
        'stop-visited'            => 'Una parada ya visitada no se puede mover.',
        'delivery-before-pickup'  => 'Una entrega no puede ir antes de la recogida del mismo envío.',
        'negative-distance'       => 'Una distancia no puede ser negativa.',
        'bad-coordinates'         => 'Introduzca latitud y longitud, dentro de sus rangos válidos.',
        'manual-cannot-plan'      => 'Esta empresa planifica las rutas a mano. Elija primero un servidor de rutas en los ajustes de Logística.',
        'too-few-stops'           => 'Un viaje necesita al menos dos paradas para planificar una ruta.',
        'missing-coordinates'     => 'Estas paradas aún no tienen posición: :stops.',
        'locked-order-impossible' => 'Las paradas bloqueadas no dejan ningún orden que mantenga cada recogida antes de su entrega.',
        'not-on-trip'             => 'Esa parada no está en ningún viaje.',
        'trip-closed'             => 'La ruta de un viaje terminado o cancelado no puede cambiar.',
        'provider-unreachable'    => 'No se pudo contactar con el servidor de rutas. Inténtelo más tarde.',
        'provider-failed'         => 'El servidor de rutas no pudo planificar esta ruta.',
        'too-many-stops'          => 'El servidor de rutas planifica como máximo :max paradas a la vez.',
        'url-not-https'           => 'La dirección del servidor de rutas debe empezar por https://.',
        'url-has-credentials'     => 'La dirección del servidor de rutas no puede contener usuario ni contraseña.',
        'url-demo-server'         => 'El servidor de demostración público de OSRM no es para producción. Use su propio servidor.',
        'url-not-public'          => 'La dirección del servidor de rutas debe ser una dirección pública de internet.',
        'osrm-needs-url'          => 'Introduzca la dirección del servidor de rutas.',
    ],
];
