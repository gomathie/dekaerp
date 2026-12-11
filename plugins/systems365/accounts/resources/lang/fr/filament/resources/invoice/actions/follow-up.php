<?php

return [
    'menu'                 => 'Relances',
    'stop'                 => 'Arrêter les relances',
    'resume'               => 'Reprendre les relances',
    'stopped'              => 'Les relances automatiques sont arrêtées pour cette facture.',
    'resumed'              => 'Les relances automatiques sont réactivées pour cette facture.',
    'expected'             => 'Date de paiement prévue',
    'expected-description' => 'Quand le client a dit qu\'il paierait. Elle s\'affiche sur la facture ; laissez la date vide pour la retirer.',
    'saved'                => 'Date de paiement prévue enregistrée.',
    'refused'              => 'Vous ne pouvez pas modifier les relances de cette facture.',
    'note-too-long'        => 'La note peut contenir au plus :max caractères.',
    'date-before-invoice'  => 'La date de paiement prévue ne peut pas précéder la date de la facture.',
    'expected-on'          => 'Le client prévoit de payer le :date.',
    'stopped-badge'        => 'Relances arrêtées',

    'fields' => [
        'date' => 'Date',
        'note' => 'Note',
    ],

    'history' => [
        'stopped'          => 'Relances automatiques arrêtées par :name.',
        'resumed'          => 'Relances automatiques reprises par :name.',
        'expected-set'     => 'Date de paiement prévue fixée au :date par :name.',
        'expected-cleared' => 'Date de paiement prévue retirée par :name.',
    ],
];
