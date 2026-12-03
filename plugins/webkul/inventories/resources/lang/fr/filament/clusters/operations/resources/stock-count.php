<?php

return [
    'navigation' => [
        'title'  => 'Inventaires',
        'single' => 'Inventaire',
    ],
    'form' => [
        'location'      => 'Entrepôt ou emplacement',
        'location-help' => 'Tout ce qui est stocké ici et dans les emplacements en dessous est listé.',
        'counter'       => 'Compteur',
        'scheduled-at'  => 'Date du comptage',
        'note'          => 'Note',
    ],
    'infolist' => [
        'name'         => 'Comptage',
        'state'        => 'Statut',
        'kind'         => 'Type',
        'kinds'        => [
            'manual' => 'Manuel',
            'cycle'  => 'Comptage tournant',
        ],
        'location'     => 'Entrepôt ou emplacement',
        'counter'      => 'Compteur',
        'scheduled-at' => 'Date du comptage',
        'applied-by'   => 'Appliqué par',
        'applied-at'   => 'Appliqué le',
        'note'         => 'Note',
    ],
    'table' => [
        'name'         => 'Comptage',
        'location'     => 'Entrepôt ou emplacement',
        'counter'      => 'Compteur',
        'scheduled-at' => 'Date du comptage',
        'lines'        => 'Lignes',
        'state'        => 'Statut',
    ],
    'actions' => [
        'cycle-counts' => [
            'label'       => 'Créer les comptages tournants',
            'description' => 'Liste les produits à compter selon leur classe A, B ou C, un comptage par entrepôt. Cela s’exécute aussi chaque matin.',
            'done'        => '{0} Rien à compter pour le moment.|{1} :count comptage tournant créé.|[2,*] :count comptages tournants créés.',
        ],
        'frequencies' => [
            'label'       => 'Fréquence de comptage',
            'description' => 'La fréquence de comptage de chaque classe. Les classes sont calculées chaque mois sur les ventes des 12 derniers mois : A fait 80 % de la valeur, B les 15 % suivants, C le reste.',
            'a'           => 'Classe A tous les',
            'b'           => 'Classe B tous les',
            'c'           => 'Classe C tous les',
            'days'        => 'jours',
            'saved'       => 'Fréquence de comptage enregistrée.',
        ],
        'start' => [
            'label' => 'Commencer le comptage',
            'done'  => 'Comptage commencé.',
        ],
        'print' => [
            'label' => 'Imprimer la feuille de comptage',
        ],
        'submit' => [
            'label'       => 'Soumettre',
            'description' => 'Le comptage se ferme et attend une personne autorisée à l’appliquer. Les lignes vides ne sont pas modifiées.',
            'done'        => 'Comptage soumis.',
        ],
        'apply' => [
            'label'       => 'Appliquer au stock',
            'description' => 'Chaque ligne comptée devient le stock en main, enregistrée comme un ajustement. Les mouvements depuis le début du comptage sont pris en compte.',
            'done'        => 'Stock mis à jour à partir du comptage.',
        ],
        'cancel' => [
            'label' => 'Annuler le comptage',
            'done'  => 'Comptage annulé.',
        ],
    ],
    'lines' => [
        'title'          => 'Lignes',
        'location'       => 'Emplacement',
        'product'        => 'Produit',
        'lot'            => 'Lot',
        'expected'       => 'Attendu',
        'counted'        => 'Compté',
        'difference'     => 'Écart',
        'applied'        => 'Appliqué',
        'counted-filter' => 'Compté',
        'add'            => [
            'label' => 'Ajouter une ligne',
        ],
    ],
    'sheet' => [
        'title'      => 'Feuille de comptage',
        'location'   => 'Entrepôt ou emplacement',
        'counter'    => 'Compteur',
        'date'       => 'Date',
        'place'      => 'Emplacement',
        'product'    => 'Produit',
        'lot'        => 'Lot',
        'unit'       => 'Unité',
        'counted'    => 'Compté',
        'empty'      => 'Aucun stock ici.',
        'counted-by' => 'Compté par (nom et signature)',
        'checked-by' => 'Vérifié par (nom et signature)',
    ],
];
