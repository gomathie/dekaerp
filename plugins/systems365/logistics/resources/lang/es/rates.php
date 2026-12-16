<?php

return [
    'errors' => [
        'no-card'             => 'Ninguna tarifa activa es válida para este tipo de servicio en la fecha de recogida.',
        'no-card-in-currency' => 'Ninguna tarifa está en la moneda del envío.',
        'no-line'             => 'Ningún precio de las tarifas cubre este destino y este peso o volumen.',
        'no-product'          => 'La tarifa ":card" no tiene un producto de servicio de esta empresa.',
    ],

    'charge' => [
        'action'           => 'Tarificar con la tarifa',
        'priced'           => 'Cargo añadido desde la tarifa',
        'not-priced'       => 'Sin precio de tarifa',
        'description'      => ':product (:card, :zone)',
        'description-free' => ':product (:card, :zone, gratis por encima del umbral)',
        'everywhere'       => 'todos los destinos',
    ],

    'cards' => [
        'model'      => 'Tarifa',
        'navigation' => 'Tarifas',

        'fields' => [
            'service-type'     => 'Tipo de servicio',
            'any-service-type' => 'Cualquier tipo de servicio',
            'basis'            => 'Se cobra por',
            'product'          => 'Se factura como',
            'product-helper'   => 'El producto de servicio con el que se factura el cargo.',
            'currency'         => 'Moneda',
            'valid-from'       => 'Válida desde',
            'valid-until'      => 'Válida hasta',
            'free-over'        => 'Gratis cuando la mercancía vale al menos',
            'free-over-helper' => 'Se compara con el valor declarado del envío. Déjelo vacío para cobrar siempre.',
            'lines'            => 'Precios',
            'zone'             => 'Zona',
            'everywhere'       => 'En todas partes',
            'from'             => 'Desde (:unit)',
            'to'               => 'Hasta (:unit)',
            'to-helper'        => 'Vacío: sin límite superior.',
            'fixed-price'      => 'Precio fijo',
            'unit-price'       => 'Precio por :unit',
        ],
    ],

    'zones' => [
        'model'      => 'Zona de tarifa',
        'navigation' => 'Zonas de tarifa',

        'fields' => [
            'country'             => 'País',
            'state'               => 'Estado o región',
            'zip-prefixes'        => 'Códigos postales que empiezan por',
            'zip-prefixes-helper' => 'Separe varios con comas. Vacío: cualquier código postal.',
        ],
    ],
];
