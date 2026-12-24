<?php

return [
    'title'        => 'Suivi d’expédition',
    'loading'      => 'Chargement de votre expédition…',
    'shipment'     => 'Expédition :number',
    'reference'    => 'Votre référence : :reference',
    'eta'          => 'Livraison prévue : :date',
    'delivered-at' => 'Livrée le :date',
    'history'      => 'Progression',
    'no-history'   => 'Aucune étape enregistrée pour l’instant.',

    'unavailable' => [
        'title'   => 'Suivi indisponible',
        'message' => 'Ce lien de suivi n’est pas valide ou a expiré. Demandez-en un nouveau à l’expéditeur.',
    ],

    'mail' => [
        'track' => 'Suivre votre expédition',
    ],

    'notices' => [
        'eta' => 'Livraison prévue : :date.',

        'dispatched' => [
            'title' => 'Votre expédition :number est en route',
            'body'  => ':company a expédié votre envoi :number.',
        ],

        'out-for-delivery' => [
            'title' => 'Votre expédition :number est en cours de livraison',
            'body'  => 'Votre expédition :number de :company est en cours de livraison.',
        ],

        'delivered' => [
            'title' => 'Votre expédition :number a été livrée',
            'body'  => 'Votre expédition :number de :company a été livrée.',
        ],

        'failed' => [
            'title' => 'Nous n’avons pas pu livrer votre expédition :number',
            'body'  => ':company n’a pas pu livrer votre expédition :number. Vous serez contacté pour convenir de la livraison.',
        ],
    ],

    'actions' => [
        'share' => [
            'label'        => 'Lien de suivi',
            'heading'      => 'Créer un lien de suivi ?',
            'description'  => 'Toute personne disposant du lien voit le statut et la progression de cette expédition, jamais ses frais, sa marchandise ni ses notes. Il est valable :days jours. Copiez-le maintenant : il n’est affiché qu’une fois.',
            'notification' => 'Lien de suivi créé. Copiez-le maintenant : il n’est affiché qu’une fois.',
            'whatsapp'      => 'Partager sur WhatsApp',
            'whatsapp-text' => 'Suivez votre livraison :reference ici : :url',
        ],
    ],
];
