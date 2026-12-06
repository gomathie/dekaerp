<?php

return [
    'title' => 'Enregistrer un paiement',

    'paid-now' => [
        'label'       => 'Payée maintenant',
        'helper'      => 'L\'enregistrement confirme la facture et enregistre le paiement complet.',
        'invalid'     => 'Ce moyen de paiement ne peut pas être utilisé pour cette facture.',
        'not-allowed' => 'Vous n\'êtes pas autorisé à enregistrer des paiements.',
    ],

    'form' => [
        'more-options' => 'Plus d\'options',
        'hints'        => [
            'balance-after'  => 'Solde après ce paiement : :amount',
            'kept-as-credit' => ':amount sera conservé comme crédit pour ce client',
        ],
        'fields'       => [
            'paid-how'               => 'Comment a-t-il été payé ?',
            'new-way'                => 'Nouveau moyen de paiement (ex. Wave, carte)',
            'journal'                => 'Journal',
            'amount'                 => 'Montant',
            'currency'               => 'Devise',
            'payment-method-line'    => 'Ligne de mode de paiement',
            'payment-date'           => 'Date de paiement',
            'recipient-bank-account' => 'Compte bancaire du bénéficiaire',
            'communication'          => 'Référence',
            'communication-help'     => 'Numéro de transaction, de chèque ou de Mobile Money. Par défaut, le numéro de la facture.',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title'      => 'Échec du paiement',
            'plain-body' => 'Ce paiement n’a pas pu être préparé. Notre équipe a été prévenue. Réessayez dans un instant ou contactez le support.',
        ],
    ],

    'bank-charges' => [
        'label'   => 'Frais bancaires',
        'helper'  => 'Ce que la banque a retenu. Le montant ci-dessus est ce que le client a payé ; la facture est soldée et les frais sont passés en charge.',
        'account' => 'Compte des frais bancaires',
        'line'    => 'Frais bancaires',

        'errors' => [
            'received-only' => 'Les frais bancaires s’appliquent à un encaissement client.',
            'full-only'     => 'Les frais bancaires exigent un paiement qui solde la facture (:due). Enregistrez un paiement partiel sans frais bancaires.',
            'too-large'     => 'Les frais bancaires doivent être inférieurs au montant payé.',
            'account'       => 'Choisissez un compte de charges de la société pour les frais bancaires.',
        ],
    ],
];
