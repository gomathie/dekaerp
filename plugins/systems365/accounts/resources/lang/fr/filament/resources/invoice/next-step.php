<?php

return [
    'status' => [
        'draft'            => 'Brouillon',
        'overdue'          => 'En retard de :days jour|En retard de :days jours',
        'partly-overdue'   => 'Payée en partie · en retard de :days jour|Payée en partie · en retard de :days jours',
        'due-today'        => 'Échéance aujourd’hui',
        'partly-due-today' => 'Payée en partie · échéance aujourd’hui',
        'due-in'           => 'Échéance dans :days jour|Échéance dans :days jours',
        'partly-due-in'    => 'Payée en partie · échéance dans :days jour|Payée en partie · échéance dans :days jours',
    ],

    'message' => [
        'draft'   => 'Pas encore envoyée. Confirmez-la quand elle est prête, ou utilisez Imprimer et envoyer : l’envoi la confirme aussi.',
        'overdue' => 'Le paiement est en retard. Envoyez une relance, ou enregistrez le paiement s’il est arrivé.',
        'open'    => 'Envoyez-la au client, puis enregistrez le paiement à son arrivée.',
    ],

    'summary' => [
        'paid-on'    => 'Payé le :date',
        'amount-due' => 'Montant dû',
    ],
];
