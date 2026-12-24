<?php

// Driver phone API (2026-12-23).
return [
    'errors' => [
        'not-your-trip'    => 'Ce trajet n’est pas le vôtre.',
        'trip-closed'      => 'Ce trajet est terminé ou annulé.',
        'stop-not-on-trip' => 'Cet arrêt ne fait pas partie de votre trajet.',
        'no-vehicle'       => 'Ce trajet n’a pas de véhicule.',
    ],
    'problem' => [
        'at'    => '(constaté à :time)',
        'note'  => 'Problème signalé par le chauffeur (:kind) : :description',
        'kinds' => [
            'breakdown' => 'Panne',
            'accident' => 'Accident',
            'damage' => 'Dégât',
            'delay' => 'Retard',
            'road' => 'Problème de route',
            'other' => 'Autre',
        ],
    ],
];
