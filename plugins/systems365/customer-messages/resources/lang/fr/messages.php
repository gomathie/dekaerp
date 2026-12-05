<?php

return [
    'model' => [
        'singular' => 'Message',
        'plural'   => 'Messages',
    ],

    'navigation' => 'Messages',
    'new'        => 'Nouveau message',

    'errors' => [
        'already-sent'    => 'Ce message est déjà parti et ne peut plus être modifié.',
        'too-far'         => 'Choisissez une date dans l’année à venir.',
        'too-many-tests'  => 'Trop de messages de test. Réessayez dans quelques minutes.',
        'test-phone'      => 'Saisissez un numéro de mobile pour le test, avec l’indicatif du pays s’il est à l’étranger.',
        'no-channel'      => 'Choisissez SMS, e-mail ou les deux.',
        'no-body'         => 'Rédigez le message.',
        'no-subject'      => 'Un e-mail doit avoir un objet.',
        'no-sms-provider' => 'Cette société n’a pas encore de compte SMS. Demandez à votre administrateur de le configurer dans Sociétés → E-mail et SMS.',
        'no-customers'    => 'Aucun client ne correspond. Choisissez d’autres clients ou une autre étiquette.',
        'not-allowed'     => 'Vous ne pouvez pas envoyer de messages pour cette société.',
    ],

    'email' => [
        'sent-by'     => 'Envoyé par :company.',
        'unsubscribe' => 'Ne plus recevoir ces messages',
    ],

    'unsubscribe' => [
        'title'      => 'Arrêter les messages',
        'body'       => 'Cliquez sur le bouton et :company cessera de vous envoyer des messages par e-mail et SMS. Les avis importants concernant votre compte peuvent encore vous parvenir.',
        'button'     => 'Arrêter les messages',
        'done-title' => 'C’est fait',
        'done-body'  => ':company ne vous enverra plus de messages.',
    ],

    'form' => [
        'sections' => [
            'recipients' => 'Destinataires',
            'content'    => 'Message',
            'when'       => 'Quand',
        ],

        'title'      => 'Nom',
        'title-help' => 'Pour vous seulement, par ex. « Vœux de Noël ». Les clients ne le voient pas.',
        'send-sms'   => 'Envoyer par SMS',
        'send-email' => 'Envoyer par e-mail',

        'sms-warning' => [
            'heading' => 'N’envoyez des SMS qu’aux clients qui les attendent',
            'body'    => 'Un SMS non désiré est un spam. Les clients se plaignent, le fournisseur SMS peut bloquer votre nom d’expéditeur et la loi donne aux clients le droit de refuser les messages commerciaux. Envoyez ce qui leur est utile, pas trop souvent.',
        ],

        'no-sms-provider' => [
            'heading' => 'Pas de compte SMS pour cette société',
            'body'    => 'Les SMS partent par le compte SMS de la société (par exemple mNotify). Demandez à votre administrateur de le configurer dans Sociétés → E-mail et SMS.',
        ],

        'audience'         => 'À',
        'customer'         => 'Client',
        'customers'        => 'Clients',
        'foreign-customer' => 'Choisissez uniquement des clients de cette société.',
        'tag'              => 'Étiquette',
        'counts'           => ':customers clients · :mobiles avec un mobile · :emails avec un e-mail',
        'counts-opted-out' => '{1} :count a refusé les messages|[2,*] :count ont refusé les messages',

        'important'      => 'Avis important',
        'important-help' => 'Envoyer aussi aux clients qui ont refusé les messages.',

        'important-warning' => [
            'heading' => 'Uniquement pour les avis que les clients doivent recevoir',
            'body'    => 'Ce message atteint des clients qui ont demandé à ne plus recevoir de messages. Utilisez-le seulement pour des avis de service, comme une fermeture, un changement d’adresse ou un problème sur leur compte, jamais pour une promotion. Votre nom est conservé avec le message.',
        ],

        'subject'   => 'Objet de l’e-mail',
        'body'      => 'Message',
        'body-help' => 'Insérez {name} pour le nom du client et {company} pour le nom de votre société.',
        'sms-size'  => '{1} SMS : :characters caractères, :parts partie|[2,*] SMS : :characters caractères, :parts parties',
        'send-now'  => 'Envoyer maintenant',
        'schedule'  => 'Programmer',
        'send-at'   => 'Envoyer le',
    ],

    'view' => [
        'status'       => 'Statut',
        'channels'     => 'Envoyé par',
        'audience'     => 'À',
        'sent-at'      => 'Envoyé',
        'send-at'      => 'Départ',
        'sent'         => 'Envoyés',
        'failed'       => 'Échecs',
        'skipped'      => 'Ignorés',
        'skipped-help' => 'Clients sans numéro ou adresse utilisable, ou qui ont refusé les messages.',
        'important'    => 'Avis important',
        'important-by' => 'Marqué important par :name',
        'content'      => 'Message',
        'subject'      => 'Objet de l’e-mail',
    ],

    'table' => [
        'title'        => 'Message',
        'channels'     => 'Par',
        'audience'     => 'À',
        'when'         => 'Quand',
        'status'       => 'Statut',
        'sent-summary' => ':sent envoyés · :failed échecs',

        'actions' => [
            'view'   => 'Ouvrir',
            'edit'   => 'Modifier',
            'delete' => 'Supprimer',
        ],

        'empty' => [
            'heading'     => 'Aucun message pour l’instant',
            'description' => 'Envoyez des vœux, un avis ou une nouvelle à un client ou à plusieurs, par SMS ou e-mail.',
        ],
    ],

    'recipients' => [
        'title'            => 'Destinataires',
        'customer'         => 'Client',
        'deleted-customer' => 'Contact supprimé',
        'channel'          => 'Par',
        'address'          => 'Numéro ou e-mail',
        'status'           => 'Statut',
        'sent-at'          => 'Envoyé',
    ],

    'send' => [
        'schedule'                    => 'Programmer',
        'send-now'                    => 'Envoyer maintenant',
        'confirm-schedule'            => 'Programmer ce message ?',
        'confirm-send'                => 'Envoyer ce message maintenant ?',
        'confirm-count'               => '{0} Aucun client ne le recevra.|{1} Il part vers 1 client.|[2,*] Il part vers :count clients.',
        'test'                        => 'M’envoyer un test',
        'test-tooltip'                => 'M’envoyer un test',
        'test-description'            => 'Le message n’est envoyé qu’à vous, pour voir comment il se lit.',
        'test-submit'                 => 'Envoyer le test',
        'test-phone'                  => 'Votre numéro de mobile',
        'test-sent'                   => 'Test envoyé',
        'test-failed'                 => 'Le test n’a pas pu être envoyé. Vérifiez les réglages SMS et e-mail de la société.',
        'scheduled'                   => 'Message programmé',
        'sending'                     => 'Le message part',
        'save-draft'                  => 'Enregistrer le brouillon',
        'save-scheduled'              => 'Enregistrer',
        'refused'                     => 'Le message n’a pas été envoyé',
        'cancel-schedule'             => 'Arrêter la programmation',
        'cancel-schedule-tooltip'     => 'Arrêter la programmation et le garder comme brouillon',
        'cancel-schedule-description' => 'Le message ne partira pas. Il reste un brouillon que vous pourrez envoyer plus tard.',
        'cancelled'                   => 'Programmation arrêtée. Le message est de nouveau un brouillon.',
    ],

    'settings' => [
        'navigation'           => 'Réglages des messages',
        'title'                => 'Messages aux clients',
        'subheading'           => 'Pour :company',
        'status'               => 'Statut',
        'off-explanation'      => 'Les messages sont désactivés pour cette société. Activez-les pour envoyer des SMS et des e-mails aux clients.',
        'on'                   => 'Activés',
        'off'                  => 'Désactivés',
        'sms-provider'         => 'Compte SMS',
        'sms-provider-ready'   => 'Prêt (:provider)',
        'sms-provider-missing' => 'Non configuré. L’e-mail fonctionne ; les SMS ont besoin du compte SMS de la société (Sociétés → E-mail et SMS).',
        'sms'                  => 'SMS',
        'sms-footer'           => 'Ligne ajoutée à chaque SMS',
        'sms-footer-help'      => 'Par exemple comment arrêter les messages : « Pour arrêter, appelez le 024 000 0000 ». Les clients ne peuvent pas répondre STOP à un nom d’expéditeur.',
        'save'                 => 'Enregistrer',
        'saved'                => 'Enregistré',
        'enable'               => 'Activer',
        'enable-description'   => 'Le personnel autorisé pourra alors envoyer des SMS et des e-mails aux clients de cette société.',
        'enabled'              => 'Les messages aux clients sont activés',
        'disable'              => 'Désactiver',
        'disable-description'  => 'Les messages programmés s’arrêtent jusqu’à ce que les messages soient réactivés.',
        'disabled'             => 'Les messages aux clients sont désactivés',
    ],

    'contact' => [
        'send'              => 'Envoyer un message',
        'stop'              => 'Arrêter les messages',
        'stop-tooltip'      => 'Arrêter les messages à ce client',
        'stop-description'  => 'Ce client ne recevra plus de messages de votre société, sauf les avis importants.',
        'stopped'           => 'Messages arrêtés pour ce client',
        'allow'             => 'Autoriser les messages',
        'allow-tooltip'     => 'Ce client a refusé les messages. Les autoriser de nouveau',
        'allow-description' => 'Faites-le seulement si le client a demandé à recevoir de nouveau des messages.',
        'allowed'           => 'Messages de nouveau autorisés',
        'tab'               => 'Messages',
        'opted-out'         => 'A refusé les messages',
        'receives'          => 'Reçoit les messages',
        'history'           => 'Derniers messages',
        'empty'             => 'Aucun message envoyé pour l’instant.',
    ],
];
