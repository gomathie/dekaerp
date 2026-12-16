<?php

return [
    'errors' => [
        'not-configured'   => 'Aucune plateforme GPS n’est configurée pour cette société.',
        'address-refused'  => 'Cette adresse n’est pas autorisée. Utilisez l’adresse HTTPS de la plateforme.',
        'sign-in-failed'   => 'La plateforme GPS a refusé la connexion. Vérifiez les informations du compte.',
        'http-error'       => 'La plateforme GPS a répondu par une erreur (HTTP :status).',
        'invalid-response' => 'La plateforme GPS a envoyé une réponse que DEKA ne sait pas lire.',
        'platform-error'   => 'La plateforme GPS a signalé une erreur (code :code).',
        'too-frequent'     => 'La plateforme GPS demande de ralentir. DEKA réessaiera plus tard.',
        'unreachable'      => 'La plateforme GPS est injoignable.',
    ],
];
