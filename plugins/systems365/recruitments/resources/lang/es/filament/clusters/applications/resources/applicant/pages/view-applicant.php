<?php

return [
    'header-actions' => [
        'delete' => [
            'notification' => [
                'title' => 'Candidato eliminado',
                'body'  => 'El candidato se ha eliminado correctamente.',
            ],
        ],

        'refuse' => [
            'title'        => 'Motivo del rechazo',
            'form'         => [
                'fields' => [
                    'notify'   => 'Notificar',
                    'email-to' => 'Enviar correo a',
                ],
            ],
            'no-email'     => 'El candidato no tiene correo electrónico, así que no se puede enviar el correo de rechazo.',
            'email-failed' => [
                'title' => 'Candidato rechazado, correo no enviado',
                'body'  => 'El rechazo está guardado, pero el correo no se pudo enviar. Revise la dirección y la configuración de correo de la empresa.',
            ],
            'notification' => [
                'title' => 'Candidato rechazado',
                'body'  => 'El candidato se ha rechazado correctamente.',
            ],
        ],

        'reopen' => [
            'title'        => 'Restaurar candidato del rechazo',
            'notification' => [
                'title' => 'Candidato reabierto',
                'body'  => 'El candidato se ha reabierto correctamente.',
            ],
        ],

        'state' => [
            'notification' => [
                'title' => 'Estado del candidato actualizado',
                'body'  => 'El estado del candidato se ha actualizado correctamente.',
            ],
        ],
    ],

    'mail' => [
        'application-refused' => [
            'subject' => 'Tu candidatura: :application',
        ],
    ],
];
