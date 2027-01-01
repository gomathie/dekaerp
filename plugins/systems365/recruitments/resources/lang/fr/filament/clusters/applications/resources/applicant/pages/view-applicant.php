<?php

return [
    'header-actions' => [
        'delete' => [
            'notification' => [
                'title' => 'Candidat supprimé',
                'body'  => 'Le candidat a été supprimé avec succès.',
            ],
        ],

        'refuse' => [
            'title'        => 'Motif de refus',
            'form'         => [
                'fields' => [
                    'notify'   => 'Notifier',
                    'email-to' => 'E-mail à',
                ],
            ],
            'no-email'     => 'Le candidat n\'a pas d\'adresse e-mail : aucun e-mail de refus ne peut être envoyé.',
            'email-failed' => [
                'title' => 'Candidat refusé, e-mail non envoyé',
                'body'  => 'Le refus est enregistré, mais l\'e-mail n\'a pas pu être envoyé. Vérifiez l\'adresse et les paramètres e-mail de la société.',
            ],
            'notification' => [
                'title' => 'Candidat refusé',
                'body'  => 'Le candidat a été refusé avec succès.',
            ],
        ],

        'reopen' => [
            'title'        => 'Restaurer le candidat depuis le refus',
            'notification' => [
                'title' => 'Candidat rouvert',
                'body'  => 'Le candidat a été rouvert avec succès.',
            ],
        ],

        'state' => [
            'notification' => [
                'title' => 'État du candidat mis à jour',
                'body'  => 'L\'état du candidat a été mis à jour avec succès.',
            ],
        ],
    ],

    'mail' => [
        'application-refused' => [
            'subject' => 'Votre candidature : :application',
        ],
    ],
];
