<?php

return [
    'base-currency' => [
        'title'       => 'Devise de base',
        'description' => 'Changer la devise comptable d’une société qui a déjà des écritures. Réservé au Super Admin et enregistré dans le journal d’activité.',
        'action'      => 'Changer la devise de base',
        'warning'     => 'Cette société a :count écritures comptabilisées. Elles gardent leur devise et leur taux, mais les rapports utiliseront désormais la nouvelle devise de base. Le changement, votre nom et votre raison sont enregistrés.',
        'changed'     => 'Devise de base changée',
        'fields'      => [
            'currency'           => 'Nouvelle devise de base',
            'reason'             => 'Raison',
            'move-journals'      => 'Déplacer aussi les journaux de caisse et de banque vides',
            'move-journals-help' => 'Les journaux de caisse et de banque dans l\'ancienne devise, sans écriture, passent à la nouvelle. Ceux qui ont des écritures gardent leur devise.',
        ],
    ],

    'sale-currency' => [
        'title'       => 'Question de devise sur les nouvelles factures',
        'description' => 'Pour les sociétés qui vendent dans plusieurs devises.',
        'field'       => 'Demander la devise de chaque vente',
        'helper'      => 'Une nouvelle facture, un nouveau devis ou une nouvelle commande demande d\'abord la devise et, pour une devise étrangère, fait confirmer le taux du jour. Posée seulement si la société a plusieurs devises.',
    ],

    'goods-cost' => [
        'title'       => 'Compte du coût des marchandises vendues',
        'description' => 'Pour les sociétés qui achètent des marchandises à revendre.',
        'field'       => 'Compte par défaut du coût des marchandises vendues',
        'helper'      => 'Utilisé pour les marchandises achetées sur une facture quand ni le produit ni sa catégorie n’ont de compte. Laissez vide pour utiliser le premier compte de coût des marchandises vendues du plan comptable.',
    ],

    'accounting-setup' => [
        'title'        => 'La comptabilité n’est pas configurée',
        'description'  => 'Cette société n’a pas encore de plan comptable ni de journaux de ventes et d’achats ; elle ne peut ni facturer ni encaisser.',
        'action'       => 'Configurer la comptabilité',
        'done'         => 'La comptabilité est configurée. La société peut facturer.',
        'not-possible' => 'La comptabilité n’a pas pu être configurée : aucune société ne permet de copier le plan comptable.',
        'refused'      => 'Vous ne pouvez pas configurer la comptabilité de cette société.',
    ],

    'write-off' => [
        'title'       => 'Compte de pertes sur créances',
        'description' => 'Le compte où « Passer en perte » enregistre un solde impayé d\'une facture client.',
        'field'       => 'Compte de pertes sur créances',
        'helper'      => 'En général un compte de charges de créances irrécouvrables. Toutes les pertes de cette société y vont ; il ne se change pas dans la fenêtre. Laissez vide pour désactiver « Passer en perte ».',
    ],
];
