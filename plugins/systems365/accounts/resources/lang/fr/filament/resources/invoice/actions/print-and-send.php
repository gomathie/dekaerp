<?php

return [
    'title'          => 'Imprimer et envoyer',
    'confirms-draft' => 'L’envoi confirme cette facture : elle quitte le brouillon et reçoit son numéro.',

    'modal' => [
        'title' => 'Aperçu de la facture',

        'form' => [
            'partners'         => 'Client',
            'subject'          => 'Objet',
            'description'      => 'Description',
            'files'            => 'Pièce jointe',
            'attach-pdf'       => 'Joindre la facture en PDF',
            'attach-statement' => 'Joindre le relevé du client',
            'copy-me'          => 'M\'envoyer une copie (:email)',
        ],

        'action' => [
            'submit' => [
                'title' => 'Envoyer',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title'   => 'Facture envoyée',
                'body'    => 'La facture a été envoyée avec succès.',
                'sent-to' => 'Envoyée à :recipients.',
            ],

            'no-recipient' => [
                'title' => 'Rien n\'a été envoyé',
                'body'  => 'Aucun des contacts choisis n\'a d\'adresse e-mail. Ajoutez-en une au contact ou choisissez un autre contact.',
            ],
        ],
    ],

    'message' => [
        'subject'   => 'Facture :partner (Réf. :number)',
        'greeting'  => 'Bonjour :name,',
        'body'      => 'Votre facture :number de :company d’un montant de :amount est disponible. Merci de procéder au paiement dans les meilleurs délais.',
        'bank'      => 'Lors du paiement, merci d’indiquer la référence :number pour le compte :account.',
        'questions' => 'Pour toute question, n’hésitez pas à nous contacter.',
        'regards'   => 'Cordialement,',
    ],

    'card' => [
        'invoice'      => 'Facture :number',
        'amount'       => 'Montant',
        'balance'      => 'Solde dû',
        'invoice-date' => 'Date de facture',
        'due-date'     => 'Date d\'échéance',
    ],
];
