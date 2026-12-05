<?php

return [
    'error'     => 'Erreur :code',
    'dashboard' => 'Aller au tableau de bord',
    'back'      => 'Revenir en arrière',
    'sign-in'   => 'Se connecter',
    'retry'     => 'Réessayer',
    'reference' => 'Référence pour le support : :id',

    '401' => [
        'title' => 'Veuillez vous connecter',
        'body'  => 'Vous n’êtes pas connecté, ou votre session a expiré. Connectez-vous pour reprendre là où vous en étiez.',
    ],
    '403' => [
        'title' => 'Vous n’avez pas accès à cette page',
        'body'  => 'Votre rôle, ou la formule de votre société, ne la comprend pas. Demandez à l’administrateur de votre société si vous en avez besoin.',
    ],
    '404' => [
        'title' => 'Nous ne trouvons pas cette page',
        'body'  => 'Le lien est peut-être ancien, ou l’enregistrement a été supprimé ou appartient à une autre société.',
    ],
    '419' => [
        'title' => 'Cette page a expiré',
        'body'  => 'Pour votre sécurité, une page laissée ouverte longtemps expire. Revenez en arrière, actualisez la page et réessayez.',
    ],
    '429' => [
        'title' => 'Trop de demandes',
        'body'  => 'Beaucoup de demandes ont été envoyées en peu de temps. Attendez une minute, puis réessayez.',
    ],
    '500' => [
        'title' => 'Un problème est survenu de notre côté',
        'body'  => 'Nous en avons été informés et nous nous en occupons. Réessayez dans un instant.',
    ],
    '503' => [
        'title' => 'DEKA est en cours de mise à jour',
        'body'  => 'Nous installons une mise à jour. Cela prend généralement quelques minutes. Cette page fonctionnera de nouveau bientôt.',
    ],
];
