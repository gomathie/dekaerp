<?php

return [
    'errors' => [
        'not-configured'   => 'Esta empresa no tiene una plataforma GPS configurada.',
        'address-refused'  => 'Esta dirección no está permitida. Use la dirección HTTPS de la plataforma.',
        'sign-in-failed'   => 'La plataforma GPS rechazó el inicio de sesión. Revise los datos de la cuenta.',
        'http-error'       => 'La plataforma GPS respondió con un error (HTTP :status).',
        'invalid-response' => 'La plataforma GPS envió una respuesta que DEKA no puede leer.',
        'platform-error'   => 'La plataforma GPS informó un error (código :code).',
        'too-frequent'     => 'La plataforma GPS pidió ir más despacio. DEKA lo intentará más tarde.',
        'unreachable'      => 'No se pudo contactar con la plataforma GPS.',
    ],
];
