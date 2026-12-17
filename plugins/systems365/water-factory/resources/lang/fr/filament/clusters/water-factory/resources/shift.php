<?php

return [
    'navigation' => [
        'title' => 'Production par poste',
    ],
    'form' => [
        'fields' => [
            'produced-on'      => 'Date',
            'shift-name'       => 'Poste',
            'work-center'      => 'Ligne',
            'product'          => 'Produit',
            'good-bags'        => 'Sacs bons',
            'rejected-sachets' => 'Sachets rejetés',
            'film-used'        => 'Film utilisé (kg)',
            'film-lot'         => 'Lot de film',
            'packing-used'     => 'Sacs d\'emballage utilisés',
            'labels-used'      => 'Étiquettes utilisées',
            'downtime-minutes' => 'Arrêt (minutes)',
            'downtime-reason'  => 'Raison de l\'arrêt',
            'notes'            => 'Notes',
            'state'            => 'État',
            'lot'              => 'Lot',
            'order'            => 'Ordre de fabrication',
        ],
    ],
    'table' => [
        'columns' => [
            'produced-on' => 'Date',
            'shift-name'  => 'Poste',
            'product'     => 'Produit',
            'good-bags'   => 'Sacs bons',
            'lot'         => 'Lot',
            'state'       => 'État',
        ],
    ],
    'infolist' => [
        'sections' => [
            'shift' => 'Poste',
        ],
    ],
    'actions' => [
        'submit' => [
            'label'        => 'Soumettre',
            'notification' => 'Poste soumis. Le lot est en attente du contrôle qualité.',
        ],
        'reverse' => [
            'label'        => 'Annuler',
            'reason'       => 'Raison',
            'notification' => 'Poste annulé',
        ],
    ],
];
