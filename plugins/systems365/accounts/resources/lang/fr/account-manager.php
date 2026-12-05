<?php

return [
    'post-action-validate' => [
        'customer-required'    => 'Veuillez fournir un client valide pour procéder à la validation de la facture client.',
        'vendor-required'      => 'Veuillez fournir un fournisseur valide pour procéder à la validation de la facture fournisseur.',
        'bank-archived'        => 'La banque du partenaire associée à cette facture est archivée.',
        'negative-amount'      => 'La facture ne peut pas être confirmée avec un montant total négatif.',
        'date-required'        => 'Veuillez fournir une date de facture/avoir valide pour procéder à la validation de la facture/de l\'avoir.',
        'currency-archived'    => 'Vous ne pouvez pas confirmer une facture avec une devise archivée.',
        'account-deprecated'   => 'Une ou plusieurs lignes de cette facture utilisent des comptes obsolètes.',
        'lines-required'       => 'Veuillez ajouter au moins une ligne à la facture.',
        'draft-state-required' => 'Seules les factures à l\'état brouillon peuvent être confirmées.',
        'journal-archived'     => 'Vous ne pouvez pas confirmer une facture avec un journal archivé.',
        'unbalanced'           => 'Cette écriture comptable n\'est pas équilibrée et ne peut pas être comptabilisée. Le total des débits doit être égal au total des crédits.',
        'rate-missing'         => 'Cette facture n\'a pas de taux de change pour :currency : son montant dans la devise de la société serait faux. Ajoutez un taux pour :currency, puis confirmez à nouveau.',
    ],

    'change-reason' => [
        'required'            => 'Indiquez la raison de la modification d\'un document confirmé.',
        'field'               => 'Raison de la modification',
        'helper'              => 'Enregistrée dans l\'historique du document, par exemple « Le client a demandé une remise de 10 % ».',
        'reset'               => 'Remis en brouillon. Raison : :reason',
        'cancelled'           => 'Annulé. Raison : :reason',
        'api'                 => 'Modifié via l\'API',
        'cancel-has-payments' => 'Un paiement ou un avoir est imputé sur ce document, il ne peut donc pas être annulé. Retirez d\'abord le paiement ou l\'avoir, puis annulez-le.',
    ],

    'lock-date' => [
        'locked'        => 'Les écritures datées du :date ou avant sont verrouillées. Demandez d\'abord à votre administrateur de déplacer la date de verrouillage.',
        'not-allowed'   => 'Seul un administrateur de la société ou un comptable disposant de l\'autorisation de déverrouillage peut modifier la date de verrouillage.',
        'future'        => 'La date de verrouillage ne peut pas être dans le futur.',
        'action'        => 'Date de verrouillage',
        'field'         => 'Verrouiller les écritures jusqu\'au',
        'helper'        => 'Les écritures comptabilisées datées de ce jour ou avant ne peuvent plus être modifiées. Laissez vide pour déverrouiller toutes les périodes.',
        'current'       => 'Actuellement verrouillé jusqu\'au :date.',
        'none'          => 'Aucune période n\'est verrouillée.',
        'saved'         => 'Date de verrouillage enregistrée',
    ],

    'documents' => [
        'titles' => [
            'invoice'     => 'Facture ID #:name',
            'bill'        => 'Facture fournisseur ID #:name',
            'refund'      => 'Avoir fournisseur ID #:name',
            'credit-note' => 'Avoir client ID #:name',
        ],

        'labels' => [
            'invoice-date'          => 'Date de facture',
            'bill-date'             => 'Date',
            'refund-date'           => 'Date de l\'avoir fournisseur',
            'credit-note-date'      => 'Date de l\'avoir client',
            'source'                => 'Source',
            'due-date'              => 'Date d\'échéance',
            'product'               => 'Produit',
            'quantity'              => 'Quantité',
            'unit'                  => 'Unité',
            'unit-price'            => 'Prix unitaire',
            'subtotal'              => 'Sous-total',
            'tax'                   => 'Taxe',
            'discount'              => 'Remise',
            'grand-total'           => 'Total général',
            'payment-information'   => 'Informations de paiement',
            'payment-communication' => 'Communication de paiement',
            'account-details'       => 'sur les coordonnées de ce compte :',
        ],
    ],
];
