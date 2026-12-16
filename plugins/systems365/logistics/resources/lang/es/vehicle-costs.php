<?php

return [
    'document-check' => [
        'warn'  => 'Avisar y dejar salir el viaje',
        'block' => 'Rechazar el despacho',
    ],

    'expense' => [
        'fuel'     => 'Combustible: :litres L en :station',
        'service'  => 'Servicio: :description',
        'contract' => ':type :number, periodo desde :period',
    ],

    'errors' => [
        'no-category' => 'No hay ninguna categoría de gasto activa con el código :code, así que este costo no se puede registrar. Añada una en Logística > Configuración > Categorías de gastos.',
    ],

    'trip' => [
        'section'        => 'Combustible y emisiones',
        'litres'         => 'Combustible comprado en este viaje (L)',
        'co2'            => 'CO2 de ese combustible',
        'odometer-lower' => 'La lectura inicial de :reading km es menor que los :last km del vehículo el :date. Revise las lecturas del odómetro.',
    ],

    'report' => [
        'title'        => 'Costos de vehículos',
        'subheading'   => 'Costos aprobados y facturados por vehículo en el periodo elegido, o los últimos 30 días, frente a los ingresos de los envíos que transportó. Los importes se suman tal como se registraron, sin conversión de moneda.',
        'not-measured' => 'No medido',
        'columns'      => [
            'vehicle'        => 'Vehículo',
            'fuel'           => 'Combustible',
            'services'       => 'Servicios',
            'contracts'      => 'Contratos',
            'subcontracting' => 'Subcontratación',
            'other'          => 'Otros',
            'total'          => 'Costo total',
            'revenue'        => 'Ingresos',
            'km'             => 'Km',
            'cost_per_km'    => 'Costo por km',
            'co2'            => 'CO2',
            'consumption'    => 'Combustible (L/100 km)',
        ],
        'filters' => [
            'vehicle-type' => 'Tipo de vehículo',
        ],
    ],
];
