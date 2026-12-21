<?php

return [
    'model'      => 'Argent au portail',
    'navigation' => [
        'title' => 'Argent au portail',
    ],
    'columns' => [
        'collected-at' => 'Reçu',
        'held-by'      => 'Détenu par',
        'customer'     => 'Client',
        'vehicle'      => 'Véhicule',
        'method'       => 'Payé par',
        'reference'    => 'Référence',
        'amount'       => 'Montant',
        'state'        => 'État',
    ],
    'filters' => [
        'held' => 'Pas encore remis',
    ],
    'states' => [
        'held'        => 'Détenu',
        'handed_over' => 'Remis',
    ],
    'methods' => [
        'cash' => 'Espèces',
        'momo' => 'Mobile Money',
    ],
    'reported-by-phone' => 'signalé par téléphone',
    'actions'           => [
        'record' => [
            'label'          => 'Enregistrer de l\'argent',
            'load'           => 'Pour quel chargement',
            'held-by'        => 'Argent détenu par',
            'held-by-help'   => 'Pour un agent qui a appelé. Laissez vide si c\'est le vôtre.',
            'held-by-name'   => 'Ou son nom, s\'il n\'a pas de compte',
            'notification'   => 'Argent enregistré.',
        ],
        'handover' => [
            'label'        => 'Remise',
            'collections'  => 'Argent compté',
            'counted'      => 'Montant compté',
            'notification' => 'Remise faite.',
            'short'        => 'Remise faite. Il manquait de l\'argent ; c\'est sur la liste des écarts.',
        ],
    ],
];
