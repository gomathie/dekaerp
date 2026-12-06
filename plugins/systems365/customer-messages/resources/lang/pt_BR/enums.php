<?php

return [
    'status' => [
        'draft'     => 'Rascunho',
        'scheduled' => 'Agendado',
        'sending'   => 'Enviando',
        'sent'      => 'Enviado',
    ],

    'audience' => [
        'one'    => 'Um cliente',
        'tag'    => 'Clientes com uma etiqueta',
        'all'    => 'Todos os clientes',
        'picked' => 'Escolher clientes',
    ],

    'recipient-status' => [
        'pending' => 'Aguardando',
        'sent'    => 'Enviado',
        'failed'  => 'Falhou',
        'skipped' => 'Ignorado',
    ],

    'channel' => [
        'sms'   => 'SMS',
        'email' => 'E-mail',
    ],

    'reason' => [
        'opted-out'      => 'Recusou mensagens',
        'no-number'      => 'Sem número de celular',
        'invalid-number' => 'Número de celular inválido',
        'no-email'       => 'Sem endereço de e-mail',
        'invalid-email'  => 'Endereço de e-mail inválido',
        'sms-failed'     => 'O provedor de SMS não aceitou',
        'email-failed'   => 'O servidor de e-mail não aceitou',
    ],
];
