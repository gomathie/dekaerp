<?php

return [
    'status' => [
        'draft'     => 'Brouillon',
        'scheduled' => 'Programmé',
        'sending'   => 'En cours d’envoi',
        'sent'      => 'Envoyé',
    ],

    'audience' => [
        'one'    => 'Un client',
        'tag'    => 'Clients avec une étiquette',
        'all'    => 'Tous les clients',
        'picked' => 'Choisir des clients',
    ],

    'recipient-status' => [
        'pending' => 'En attente',
        'sent'    => 'Envoyé',
        'failed'  => 'Échec',
        'skipped' => 'Ignoré',
    ],

    'channel' => [
        'sms'   => 'SMS',
        'email' => 'E-mail',
    ],

    'reason' => [
        'opted-out'      => 'A refusé les messages',
        'no-number'      => 'Pas de numéro de mobile',
        'invalid-number' => 'Numéro de mobile inutilisable',
        'no-email'       => 'Pas d’adresse e-mail',
        'invalid-email'  => 'Adresse e-mail inutilisable',
        'sms-failed'     => 'Le fournisseur SMS ne l’a pas accepté',
        'email-failed'   => 'Le serveur de messagerie ne l’a pas accepté',
    ],
];
