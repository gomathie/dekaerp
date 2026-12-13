<?php

return [
    'navigation' => [
        'title' => 'Vue d’ensemble',
    ],

    'title' => 'Vue d’ensemble',

    'groups' => [
        'sales-purchases' => 'Ventes et achats',
        'operations'      => 'Opérations',
        'accounting'      => 'Comptabilité',
    ],

    'sections' => [
        'sales'     => 'Ventes',
        'purchases' => 'Achats',
        'invoices'  => 'Factures et factures fournisseurs',
    ],

    'filters' => [
        'sections'       => 'Afficher',
        'all-sections'   => 'Toutes les sections',
        'date-range'     => 'Période',
        'product'        => 'Produit',
        'all-products'   => 'Tous les produits',
        'category'       => 'Catégorie',
        'all-categories' => 'Toutes les catégories',
    ],

    'headline' => [
        'heading'         => 'En un coup d’œil',
        'sales'           => 'Ventes',
        'purchases'       => 'Achats',
        'invoices'        => 'Factures',
        'revenue'         => 'Chiffre d’affaires',
        'orders'          => '{0} Aucune vente|{1} 1 vente|[2,*] :count ventes',
        'purchase-orders' => '{0} Aucune commande|{1} 1 commande|[2,*] :count commandes',
        'open-quotations' => 'Devis ouverts',
        'spend'           => 'Dépenses d’achat',
        'open-rfqs'       => 'Demandes de prix ouvertes',
        'to-receive'      => 'À réceptionner',
        'to-receive-hint' => 'Commandes confirmées pas encore entièrement reçues',
        'empty-period'    => 'Rien sur cette période. Le plus récent date du :date ; choisissez une période plus longue ci-dessus.',
        'to-collect'      => 'À encaisser',
        'to-pay'          => 'À payer',
        'overdue'         => '{0} Aucun en retard|{1} 1 en retard|[2,*] :count en retard',
    ],

    'attention' => [
        'heading'               => 'À traiter',
        'empty'                 => 'Tout est en ordre. Rien ne vous attend.',
        'overdue-invoices'      => '{1} 1 facture en retard|[2,*] :count factures en retard',
        'overdue-bills'         => '{1} 1 facture fournisseur en retard|[2,*] :count factures fournisseur en retard',
        'bills-due-soon'        => '{1} 1 facture fournisseur à payer cette semaine|[2,*] :count factures fournisseur à payer cette semaine',
        'missing-logo'          => 'Ajoutez le logo de votre société pour l’imprimer sur les factures et les commandes',
        'old-quotations'        => '{1} 1 devis en attente depuis plus de 7 jours|[2,*] :count devis en attente depuis plus de 7 jours',
        'rfqs-to-approve'       => '{1} 1 achat à approuver|[2,*] :count achats à approuver',
        'draft-invoices'        => '{1} 1 facture brouillon à confirmer|[2,*] :count factures brouillon à confirmer',
        'draft-invoices-amount' => '{1} 1 facture brouillon à confirmer (:amount)|[2,*] :count factures brouillon à confirmer (:amount)',
    ],

    'actions' => [
        'new-invoice'   => 'Nouvelle facture',
        'new-bill'      => 'Nouvelle facture fournisseur',
        'new-quotation' => 'Nouveau devis',
        'new-rfq'       => 'Nouvelle demande de prix',
    ],

    'cash' => [
        'heading'     => 'Entrées et sorties d\'argent',
        'in'          => 'Entrées',
        'out'         => 'Sorties',
    ],

    'trend' => ':change par rapport à la période précédente',

    'modules' => [
        'heading' => 'Dans toute l\'entreprise',
        'open'    => 'Ouvrir',
    ],

    'more' => [
        'show' => 'Voir tous les graphiques et listes (:count)',
        'hide' => 'Voir moins',
    ],

    'board' => [
        'updated'       => 'Mis à jour à :time',
        'figures'       => 'Chiffres clés',
        'charts' => [
            'heading'   => 'Six mois',
            'sales'     => 'Ventes dans le temps',
            'purchases' => 'Achats dans le temps',
            'total'     => ':amount sur les 6 derniers mois',
        ],
        'orders'        => 'Ventes',
        'conversion'    => 'Devis → commande',
        'by-supplier'   => 'Dépenses par fournisseur',
        'other'         => 'Autres',
        'expenses'      => 'Dépenses',
        'expenses-paid' => 'Payé',
        'top-expenses'  => 'Principales dépenses',
        'paid'          => 'Payées',
        'open'          => 'Ouvertes',
        'overdue'       => 'En retard',
        'show'          => 'Afficher',
        'tab-overdue'   => 'En retard',
        'tab-soon'      => 'Échéance cette semaine',
        'tab-open'      => 'Toutes ouvertes',
        'nothing'       => 'Rien ici.',
        'customer'      => 'Client',
        'due'           => 'Échéance',
        'no-due-date'   => 'Sans échéance',
        'due-today'     => 'Échéance aujourd\'hui',
        'due-on'        => 'Échéance le :date',
        'days-late'     => '{1} 1 jour de retard|[2,*] :count jours de retard',
    ],
];
