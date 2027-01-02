<?php

return [
    'saved'      => 'Équipe enregistrée.',
    'navigation' => [
        'title' => 'Production par poste',
    ],
    'form' => [
        'fields' => [
            'produced-on'       => 'Date',
            'shift-name'        => 'Poste',
            'work-center'       => 'Ligne',
            'product'           => 'Produit',
            'good-bags'         => 'Sacs bons',
            'rejected-sachets'  => 'Sachets rejetés',
            'film-used'         => 'Film utilisé (kg)',
            'film-lot'          => 'Lot de film',
            'packing-used'      => 'Sacs d\'emballage utilisés',
            'packaging-waste'   => 'Sacs extérieurs abîmés',
            'from-register'     => 'Rempli depuis le registre des ensacheurs.',
            'labels-used'       => 'Étiquettes utilisées',
            'downtime-minutes'  => 'Arrêt (minutes)',
            'downtime-reason'   => 'Raison de l\'arrêt',
            'notes'             => 'Notes',
            'state'             => 'État',
            'started-by'        => 'Démarré par',
            'started-at'        => 'Démarré le',
            'lot'               => 'Lot',
            'order'             => 'Ordre de fabrication',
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
        'materials' => [
            'issued'   => 'Sacs remis',
            'expected' => 'Sacs attendus en retour',
            'check'    => 'Dernier contrôle des sacs',
            'none'     => 'Pas encore de contrôle des sacs',
            'variance' => 'Écart',
        ],
        'sections' => [
            'materials' => 'Matières et contrôle des sacs',
            'shift'     => 'Poste',
        ],
    ],
    'actions' => [
        'issue-materials' => [
            'label'        => 'Remettre les matières',
            'heading'      => 'Remettre les matières',
            'description'  => 'Déplace les rouleaux de film et les sacs extérieurs du magasin vers l\'atelier de production.',
            'bags'         => 'Sacs extérieurs',
            'rolls'        => 'Rouleaux de film',
            'notification' => 'Matières remises',
        ],
        'return-materials' => [
            'label'          => 'Recevoir les sacs rendus',
            'heading'        => 'Compter les sacs revenus',
            'description'    => 'Sacs attendus en retour : :expected',
            'bags'           => 'Sacs comptés en retour',
            'rolls'          => 'Rouleaux de film non utilisés rendus',
            'notification'   => 'Retour enregistré. Écart de sacs : :variance',
            'notification-0' => 'Retour enregistré. Le compte des sacs est juste.',
        ],
        'submit' => [
            'label'              => 'Soumettre',
            'notification'       => 'Poste soumis. Le lot est en attente du contrôle qualité.',
            'notification-ready' => 'Équipe validée. Les sacs sont prêts à la vente.',
            'film-beyond-issued' => 'Cette équipe a utilisé :kg kg de film de plus que ce qui lui a été remis. Vérifiez le film utilisé, ou notez-le au contrôle des sacs. Valider quand même ?',
        ],
        'reverse' => [
            'label'        => 'Annuler',
            'reason'       => 'Raison',
            'notification' => 'Poste annulé',
        ],
    ],
    'register' => [
        'title'  => 'Registre des ensacheurs',
        'fields' => [
            'bagger'          => 'Ensacheur',
            'assigned'        => 'Sacs remis',
            'unused-returned' => 'Sacs non utilisés rendus',
            'finished'        => 'Terminés',
            'exchanged'       => 'Sacs abîmés échangés',
            'exchanged-help'  => 'Pour information seulement : c\'est le compte des pertes de l\'équipe qui est utilisé.',
        ],
        'exchanges-warning' => 'Les sacs échangés dépassent le compte des pertes de l\'équipe. Vérifiez l\'un des deux.',
        'actions'           => [
            'add' => 'Ajouter un ensacheur',
        ],
    ],
];
