<?php

return [
    'capacity' => [
        // Warnings, not refusals: the dispatch still goes ahead (D5).
        'weight' => 'Ce trajet transporte :load kg, au-delà de la capacité de :capacity kg du véhicule.',
        'volume' => 'Ce trajet transporte :load m³, au-delà de la capacité de :capacity m³ du véhicule.',
    ],

    'off-the-road' => 'Le véhicule :vehicle est enregistré comme immobilisé (:reason).',
];
