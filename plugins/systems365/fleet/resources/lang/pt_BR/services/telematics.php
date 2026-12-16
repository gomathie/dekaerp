<?php

return [
    'errors' => [
        'not-configured'   => 'Nenhuma plataforma GPS configurada para esta empresa.',
        'address-refused'  => 'Este endereço não é permitido. Use o endereço HTTPS da plataforma.',
        'sign-in-failed'   => 'A plataforma GPS recusou o login. Confira os dados da conta.',
        'http-error'       => 'A plataforma GPS respondeu com um erro (HTTP :status).',
        'invalid-response' => 'A plataforma GPS enviou uma resposta que o DEKA não consegue ler.',
        'platform-error'   => 'A plataforma GPS informou um erro (código :code).',
        'too-frequent'     => 'A plataforma GPS pediu para ir mais devagar. O DEKA tentará de novo mais tarde.',
        'unreachable'      => 'Não foi possível contatar a plataforma GPS.',
    ],
];
