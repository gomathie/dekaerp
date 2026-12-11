<?php

return [
    'not-enabled'           => 'La flota no está activada para la empresa #:company. Un administrador puede activarla en Flota > Configuración > Ajustes.',
    'logistics-needs-fleet' => 'La flota no se puede desactivar mientras la logística esté activada para esta empresa: los viajes usan sus vehículos y conductores. Desactive primero la logística.',

    'downtime-reason-required'   => 'Indique por qué el vehículo está fuera de servicio.',
    'downtime-starts-in-future'  => 'Un periodo fuera de servicio no puede empezar en el futuro.',
    'downtime-already-open'      => 'Este vehículo ya está fuera de servicio. Primero vuelva a ponerlo en servicio.',
    'downtime-overlaps'          => 'Este inicio cae dentro de un periodo anterior fuera de servicio de este vehículo.',
    'downtime-ends-in-future'    => 'Un vehículo no puede volver al servicio en el futuro.',
    'downtime-not-open'          => 'Este vehículo no está fuera de servicio.',
    'downtime-ends-before-start' => 'El vehículo quedó fuera de servicio el :start, así que no puede volver al servicio antes.',
    'downtime-other-company'     => 'Este vehículo pertenece a una empresa de la que usted no es miembro.',
];
