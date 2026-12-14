<?php

return [
    'modules' => [
        'title'       => 'Plugins',
        'description' => 'Which installed plugins this company is entitled to. The same grants are managed from the Companies action on the Plugins page; enforcement is applied per plugin as it is rolled out.',
    ],

    'list' => [
        'modules' => 'Modules',
        'count'   => ':count sur :total',
    ],

    'page' => [
        'heading'            => 'Modules',
        'description'        => 'Activez ou désactivez un module pour cette seule entreprise. Un module requis par un autre reste actif.',
        'change'             => 'Modifier les modules',
        'change-description' => 'Cochez les modules que cette entreprise peut utiliser.',
        'saved'              => 'Modules enregistrés',
        'switch-on'          => 'Désormais disponible : :modules. Chaque module reste désactivé tant qu’il n’est pas activé dans sa propre page Paramètres, en travaillant dans cette entreprise.',
        'on'                 => 'Activés',
        'off'                => 'Désactivés',
        'none'               => 'Aucun',
        'card-title'         => ':count sur :total activés',
        'card-cta'           => 'Modifier les modules',
    ],
];
