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

    'flow' => [
        'section'     => 'Fonctionnement de cette usine',
        'description' => 'Choisissez une configuration, puis modifiez n\'importe quelle partie. Désactiver une partie la masque seulement ; rien n\'est supprimé.',
        'preset'      => 'Configuration',
        'presets'     => [
            'standard' => 'Standard : livraisons avec contrôle qualité',
            'gate'     => 'Vente au portail (comme Blue Water)',
            'custom'   => 'Combinaison propre',
        ],
        'preset-descriptions' => [
            'standard' => 'Nos camions livrent les commandes et chaque lot attend la libération qualité.',
            'gate'     => 'Les chauffeurs achètent et chargent au portail. Matières, ensacheurs, argent de la sécurité et clôture du jour sont comptés. Nos camions restent actifs.',
        ],
        'parts' => [
            'gate_sales'           => 'Vente et chargement au portail',
            'truck_deliveries'     => 'Livraisons par nos camions',
            'bagger_register'      => 'Registre des ensacheurs',
            'material_check'       => 'Remise des matières et contrôle des sacs',
            'security_collections' => 'Encaissements par la sécurité',
            'day_close'            => 'Clôture du jour avec comptage au sol',
        ],
        'on'      => 'Activé',
        'off'     => 'Désactivé',
        'actions' => [
            'preset' => [
                'label'        => 'Choisir une configuration',
                'heading'      => 'Choisissez le fonctionnement de cette usine',
                'description'  => 'Les parties sont remplies depuis la configuration. Standard active aussi la retenue qualité du produit en sachets ; Vente au portail la désactive.',
                'notification' => 'Configuration enregistrée',
            ],
            'parts' => [
                'label'        => 'Modifier les parties',
                'notification' => 'Parties enregistrées',
            ],
        ],
    ],

    'business-type' => 'Eau en sachet',
];
