<?php

return [
    'navigation' => [
        'title' => 'Paramètres',
    ],

    'title'      => 'Paramètres de l\'usine d\'eau',
    'subheading' => 'Paramètres de :company. L\'espace s\'active et se désactive par société.',
    'no-company' => 'Choisissez d\'abord une société : les paramètres de l\'usine d\'eau sont propres à chaque société.',

    'sections' => [
        'status' => 'État',
    ],

    'fields' => [
        'lot-prefix'  => 'Préfixe de lot',
        'shift-names' => 'Noms des postes',
        'checklist'   => 'Contrôles qualité',
    ],

    'status' => [
        'enabled'  => 'L\'espace usine d\'eau est activé pour cette société',
        'disabled' => 'L\'espace usine d\'eau est désactivé pour cette société',
    ],

    'actions' => [
        'defaults' => [
            'label'        => 'Enregistrer les valeurs de l\'usine',
            'notification' => 'Valeurs de l\'usine enregistrées',
        ],

        'enable' => [
            'label'        => 'Activer l\'usine d\'eau',
            'heading'      => 'Activer l\'espace usine d\'eau pour cette société ?',
            'description'  => 'La configuration et les écrans de l\'usine deviennent disponibles pour les utilisateurs de cette société qui ont les droits correspondants.',
            'notification' => 'Usine d\'eau activée',
        ],

        'disable' => [
            'label'        => 'Désactiver l\'usine d\'eau',
            'heading'      => 'Désactiver l\'espace usine d\'eau pour cette société ?',
            'description'  => 'L\'espace est masqué. Les produits et le stock existants sont conservés, et une nouvelle activation rétablit l\'accès.',
            'notification' => 'Usine d\'eau désactivée',
        ],
    ],
];
