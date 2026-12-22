<?php

return [
    'not-passed'            => 'Non réussi : :checks.',
    'not-waiting'           => 'Ce lot n\'attend pas de contrôle.',
    'own-order'             => 'Un poste crée son propre ordre de production. Envoyez plutôt le produit.',
    'shift-exists'          => 'Ce poste est déjà enregistré pour ce jour.',
    'material-not-used'     => 'L\'une des matières n\'est pas utilisée pour ce produit.',
    'material-missing'      => 'Indiquez la quantité utilisée de : :products.',
    'key-required'          => 'Envoyez un en-tête Idempotency-Key avec chaque écriture.',
    'below-stock'           => 'Chargé au-delà du stock enregistré ; le bureau vérifiera le compte.',
    'loaded-at-range'       => 'L\'heure de chargement doit être dans les 72 dernières heures.',
    'collected-at-range'    => 'L’heure de réception de l’argent doit être dans les 72 dernières heures.',
    'day-closed'            => 'Cette journée est clôturée. Ouvrez l\'équipe un autre jour.',
    'day-future'            => 'Cette journée n\'est pas encore arrivée.',
    'shift-no-product'      => 'Créez d\'abord les produits de départ (Usine d\'eau, Mise en place).',
    'shift-taken'           => 'Cette équipe est déjà ouverte pour ce jour.',
    'shift-needs-bagger'    => 'Ajoutez d\'abord au moins un ensacheur.',
    'exchanges-above-waste' => 'Les échanges dépassent les déchets comptés. Vérifiez l\'un des deux.',
    'difference-source'     => [
        'BagCheck'     => 'Contrôle des sacs',
        'FactoryDay'   => 'Journée d\'usine',
        'GateHandover' => 'Remise',
    ],
];
