<?php

return [
    'navigation' => 'Zoho Books',
    'title'      => 'Zoho Books',
    'intro'      => 'Ce que vous confirmez, modifiez ou supprimez dans DEKA est copié dans votre Zoho Books automatiquement. Vous travaillez dans DEKA. Rien ne revient de Zoho.',

    'connect' => [
        'heading' => 'Connecter votre Zoho Books',
        'text'    => 'Vous vous connectez sur la page de Zoho. DEKA ne voit jamais votre mot de passe Zoho. Les clients, factures clients, paiements reçus et dépenses sont envoyés à partir d’aujourd’hui.',
        'button'  => 'Connecter Zoho Books',
    ],

    'organization' => [
        'heading' => 'Quelle organisation ?',
        'text'    => 'Votre compte Zoho a plusieurs organisations. Choisissez celle qui reçoit les données de cette société.',
    ],

    'record' => [
        'label'          => 'Zoho Books',
        'sent'           => 'Dans Zoho Books',
        'waiting'        => 'En attente d’envoi',
        'failed'         => 'Pas envoyé à Zoho Books',
        'failed-because' => 'Pas envoyé à Zoho Books : :reason',
    ],

    'status' => [
        'connected' => 'Connecté. Envoi depuis le :date.',
        'paused'    => 'La limite d’appels de Zoho est atteinte. L’envoi reprend :time.',
        'broken'    => 'Zoho n’accepte plus la connexion. Reconnectez-vous pour continuer ; rien n’est perdu.',
    ],

    'counts' => [
        'sent-today' => 'Envoyés aujourd’hui',
        'waiting'    => 'En attente',
        'not-sent'   => 'Non envoyés',
    ],

    'not-sent' => [
        'heading' => 'Non envoyés à Zoho',
        'none'    => 'Tout est dans Zoho.',
    ],

    'recent' => [
        'heading' => 'Derniers envois',
        'none'    => 'Rien n’a encore été envoyé.',
    ],

    'kinds' => [
        'customer' => 'Client',
        'invoice'  => 'Facture',
        'payment'  => 'Paiement',
        'expense'  => 'Dépense',
    ],

    'states' => [
        'sent'    => 'envoyé',
        'void'    => 'annulé',
        'deleted' => 'supprimé',
    ],

    'actions' => [
        'retry'              => 'Réessayer',
        'retry-all'          => 'Tout réessayer',
        'skip'               => 'Laisser de côté',
        'skip-confirm'       => 'Laisser de côté ? DEKA ne l’enverra pas. Saisissez-le à la main dans Zoho s’il doit y figurer.',
        'disconnect'         => 'Déconnecter',
        'disconnect-confirm' => 'Déconnecter Zoho Books ? DEKA arrête d’envoyer. Ce qui est déjà dans Zoho y reste.',
        'reconnect'          => 'Reconnecter',
        'cancel'             => 'Annuler',
    ],

    'notices' => [
        'connected'    => 'Zoho Books est connecté.',
        'disconnected' => 'Zoho Books est déconnecté.',
        'retrying'     => 'Nouvel envoi en cours.',
    ],

    'errors' => [
        'not-allowed'     => 'Seul un administrateur de la société peut gérer la connexion Zoho Books.',
        'not-configured'  => 'Zoho Books n’est pas encore disponible. Demandez au support DEKA de l’activer.',
        'state'           => 'La réponse de Zoho ne correspond pas à votre connexion. Appuyez de nouveau sur Connecter.',
        'cancelled'       => 'La connexion à Zoho n’a pas été terminée.',
        'no-token'        => 'Zoho n’a pas donné de connexion durable. Appuyez de nouveau sur Connecter et autorisez l’accès.',
        'no-organization' => 'Ce compte Zoho n’a pas d’organisation Zoho Books.',
        'organization'    => 'Choisissez une des organisations proposées.',
        'sign-in'         => 'Zoho n’accepte plus la connexion. Reconnectez-vous.',
        'limit'           => 'La limite d’appels de Zoho est atteinte.',
        'unavailable'     => 'Zoho n’a pas répondu. DEKA réessaiera.',
        'refused'         => 'Zoho a refusé cet enregistrement.',
        'unexpected'      => 'Une erreur est survenue de notre côté. Le support DEKA est prévenu.',
        'currency'        => 'La devise n’est pas celle de la société. Saisissez-le à la main dans Zoho.',
        'contact'         => 'Son client n’a pas de nom.',
        'several-taxes'   => 'Une ligne a plusieurs taxes. Saisissez-la à la main dans Zoho.',
        'tax'             => 'Zoho n’a pas de taxe nommée « :name ». Donnez le même nom à la taxe des deux côtés, puis réessayez.',
        'account'         => 'Zoho n’a pas de compte nommé « :name ». Donnez le même nom au compte des deux côtés, puis réessayez.',
        'invoice-waiting' => 'La facture :number est encore en cours d’envoi.',
        'invoice-missing' => 'La facture :number n’est pas dans Zoho. Saisissez le paiement à la main dans Zoho, puis laissez-le de côté ici.',
        'shared-payment'  => 'Il partage un paiement Zoho avec d’autres factures. Modifiez-le à la main dans Zoho.',
        'total'           => 'Le total est de :deka dans DEKA et de :zoho dans Zoho. Vérifiez la remise et la taxe, puis réessayez.',
        'other-organization' => 'Cette société est déjà liée à une autre organisation Zoho. Choisissez celle-là, ou contactez le support DEKA.',
    ],
];
