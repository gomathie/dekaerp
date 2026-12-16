<?php

return [
    'document-check' => [
        'warn'  => 'Avertir et laisser partir le voyage',
        'block' => 'Refuser le départ',
    ],

    'expense' => [
        'fuel'     => 'Carburant : :litres L à :station',
        'service'  => 'Entretien : :description',
        'contract' => ':type :number, période du :period',
    ],

    'errors' => [
        'no-category' => 'Aucune catégorie de dépense active n’a le code :code, ce coût ne peut donc pas être enregistré. Ajoutez-en une sous Logistique > Configuration > Catégories de dépenses.',
    ],

    'trip' => [
        'section'        => 'Carburant et émissions',
        'litres'         => 'Carburant acheté pendant ce voyage (L)',
        'co2'            => 'CO2 de ce carburant',
        'odometer-lower' => 'Le relevé de départ de :reading km est inférieur aux :last km du véhicule le :date. Vérifiez les relevés du compteur.',
    ],

    'report' => [
        'title'        => 'Coûts des véhicules',
        'subheading'   => 'Coûts approuvés et facturés par véhicule pour la période choisie, ou les 30 derniers jours, face au chiffre d’affaires des expéditions transportées. Les montants sont additionnés tels qu’enregistrés, sans conversion de devise.',
        'not-measured' => 'Non mesuré',
        'columns'      => [
            'vehicle'        => 'Véhicule',
            'fuel'           => 'Carburant',
            'services'       => 'Entretiens',
            'contracts'      => 'Contrats',
            'subcontracting' => 'Sous-traitance',
            'other'          => 'Autres',
            'total'          => 'Coût total',
            'revenue'        => 'Chiffre d’affaires',
            'km'             => 'Km',
            'cost_per_km'    => 'Coût par km',
            'co2'            => 'CO2',
            'consumption'    => 'Carburant (L/100 km)',
        ],
        'filters' => [
            'vehicle-type' => 'Type de véhicule',
        ],
    ],
];
