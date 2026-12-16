<?php

return [
    'group'      => 'Général',
    'title'      => 'Intégrations',
    'subheading' => 'Connexions aux services externes utilisées par toutes les entreprises. Seul un super administrateur voit cette page.',
    'none'       => 'Aucune intégration n\'est encore disponible.',

    'errors' => [
        'not-allowed' => 'Seul un super administrateur actif peut modifier les intégrations.',
    ],

    'companies' => [
        'title'        => 'Connexions des entreprises',
        'description'  => 'Chaque service externe connecté par les entreprises clientes, et les entreprises qui l\'utilisent. En lecture seule.',
        'empty'        => 'Aucune entreprise n\'a encore connecté de service externe.',
        'count'        => '{1} :count entreprise|[2,*] :count entreprises',
        'changed-in'   => 'Modifié dans :place',
        'company-page' => 'Page de l\'entreprise › E-mail et SMS',
        'columns'      => [
            'company'  => 'Entreprise',
            'provider' => 'Fournisseur',
            'status'   => 'Statut',
            'checked'  => 'Dernière vérification',
        ],
        'statuses' => [
            'working' => 'Fonctionne',
            'failing' => 'En échec',
            'waiting' => 'En attente',
            'off'     => 'Désactivé',
        ],
        'services' => [
            'email' => 'Serveur e-mail',
            'sms'   => 'SMS',
        ],
    ],
];
