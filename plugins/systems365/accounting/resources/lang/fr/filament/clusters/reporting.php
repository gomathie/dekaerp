<?php

return [
    'navigation' => [
        'title' => 'Rapports',
    ],
    'common' => [
        'from-to'                  => ':report - Du :from au :to',
        'expand-all'               => 'Tout développer',
        'collapse-all'             => 'Tout réduire',
        'account'                  => 'Compte',
        'date'                     => 'Date',
        'communication'            => 'Communication',
        'partner'                  => 'Partenaire',
        'journal'                  => 'Journal',
        'invoice-date'             => 'Date de facture',
        'due-date'                 => 'Date d\'échéance',
        'debit'                    => 'Débit',
        'credit'                   => 'Crédit',
        'balance'                  => 'Solde',
        'total'                    => 'Total',
        'opening-balance'          => 'Solde d\'ouverture',
        'initial-balance'          => 'Solde initial',
        'end-balance'              => 'Solde final',
        'not-due'                  => 'Non échu',
        'no-data'                  => 'Aucune donnée disponible',
        'no-accounts-transactions' => 'Aucun compte avec des transactions durant cette période',
    ],
    'pages' => [
        'balance-sheet' => [
            'navigation' => [
                'title' => 'Bilan',
                'group' => 'Rapports de synthèse',
            ],
            'actions' => [
                'export-excel' => 'Exporter vers Excel',
                'export-pdf'   => 'Exporter vers PDF',
            ],
            'filters' => [
                'date-range' => 'Période',
                'journals'   => 'Journaux',
            ],
            'content' => [
                'sections' => [
                    'assets' => [
                        'title'       => 'ACTIF',
                        'total-label' => 'Total ACTIF',
                        'subsections' => [
                            'current-assets' => [
                                'title'       => 'Actifs circulants',
                                'total-label' => 'Total actifs circulants',
                            ],
                            'fixed-assets' => [
                                'title'       => 'Immobilisations',
                                'total-label' => 'Total immobilisations',
                            ],
                            'non-current-assets' => [
                                'title'       => 'Actifs non courants',
                                'total-label' => 'Total actifs non courants',
                            ],
                        ],
                    ],
                    'liabilities' => [
                        'title'       => 'PASSIF',
                        'total-label' => 'Total PASSIF',
                        'subsections' => [
                            'current-liabilities' => [
                                'title'       => 'Passifs circulants',
                                'total-label' => 'Total passifs circulants',
                            ],
                            'non-current-liabilities' => [
                                'title'       => 'Passifs non courants',
                                'total-label' => 'Total passifs non courants',
                            ],
                        ],
                    ],
                    'equity' => [
                        'title'       => 'CAPITAUX PROPRES',
                        'total-label' => 'Total CAPITAUX PROPRES',
                        'subsections' => [
                            'unallocated-earnings' => [
                                'title'          => 'Résultats non affectés',
                                'current-year'   => 'Résultat non affecté de l\'exercice en cours',
                                'previous-years' => 'Résultats non affectés des exercices précédents',
                                'total-label'    => 'Total résultats non affectés',
                            ],
                            'retained-earnings' => [
                                'title'       => 'Report à nouveau',
                                'total-label' => 'Total report à nouveau',
                            ],
                        ],
                    ],
                ],
                'grand-total-label' => 'PASSIF + CAPITAUX PROPRES',
            ],
        ],
        'profit-loss' => [
            'navigation' => [
                'title' => 'Compte de résultat',
                'group' => 'Rapports de synthèse',
            ],
            'actions' => [
                'export-excel' => 'Exporter vers Excel',
                'export-pdf'   => 'Exporter vers PDF',
            ],
            'filters' => [
                'date-range' => 'Période',
                'journals'   => 'Journaux',
            ],
            'content' => [
                'sections' => [
                    'revenue' => [
                        'title'         => 'PRODUITS',
                        'total-label'   => 'Total des produits',
                        'empty-message' => 'Aucun compte de produits avec des transactions durant cette période',
                    ],
                    'cost-of-sales' => [
                        'title'        => 'COÛT DES MARCHANDISES VENDUES',
                        'total-label'  => 'Total du coût des marchandises vendues',
                        'gross-profit' => 'Marge brute',
                        'gross-loss'   => 'Perte brute',
                    ],
                    'expenses' => [
                        'title'         => 'CHARGES',
                        'total-label'   => 'Total des charges',
                        'empty-message' => 'Aucun compte de charges avec des transactions durant cette période',
                    ],
                ],
            ],
        ],
        'general-ledger' => [
            'navigation' => [
                'title' => 'Grand livre',
                'group' => 'Rapports d\'audit',
            ],
            'actions' => [
                'export-excel' => 'Exporter vers Excel',
                'export-pdf'   => 'Exporter vers PDF',
            ],
            'filters' => [
                'date-range' => 'Période',
                'journals'   => 'Journaux',
            ],
        ],
        'tax-summary' => [
            'navigation' => [
                'title' => 'Récapitulatif des taxes',
                'group' => 'Rapports d\'audit',
            ],
            'actions'  => ['export-excel' => 'Exporter vers Excel'],
            'filters'  => ['date-range' => 'Période'],
            'columns'  => ['tax' => 'Taxe', 'rate' => 'Taux', 'base' => 'Montant imposable', 'amount' => 'Taxe'],
            'sections' => ['sales' => 'Sur les ventes (collectée)', 'purchases' => 'Sur les achats (payée)'],
            'totals'   => [
                'collected'       => 'Total collecté',
                'paid'            => 'Total payé',
                'net'             => 'Net',
                'net-payable'     => 'Taxe nette à payer',
                'net-reclaimable' => 'Taxe nette à récupérer',
            ],
            'empty' => 'Aucune taxe sur cette période.',
            'note'  => 'Calculé à partir des factures, factures fournisseur, avoirs et remboursements comptabilisés et datés dans la période. Les avoirs et remboursements réduisent les totaux. Vérifiez avec votre comptable avant toute déclaration.',
        ],
        'cash-flow' => [
            'navigation' => [
                'title' => 'Flux de trésorerie',
                'group' => 'Rapports de synthèse',
            ],
            'actions'  => ['export-excel' => 'Exporter vers Excel'],
            'filters'  => ['date-range' => 'Période'],
            'columns'  => ['account' => 'Provenance ou destination', 'in' => 'Entrées', 'out' => 'Sorties', 'net' => 'Net'],
            'sections' => ['operating' => 'Activités opérationnelles', 'investing' => 'Activités d’investissement', 'financing' => 'Activités de financement'],
            'totals'   => [
                'opening' => 'Trésorerie en début de période',
                'section' => 'Trésorerie nette',
                'net'     => 'Variation nette de trésorerie',
                'closing' => 'Trésorerie en fin de période',
            ],
            'other' => 'Autre',
            'empty' => 'Aucun mouvement de trésorerie dans la période.',
            'note'  => 'Calculé à partir des écritures comptabilisées sur les comptes de banque et de caisse. Chaque écriture apparaît sous le compte de sa contrepartie. Les virements entre vos propres comptes de banque et de caisse sont exclus.',
        ],
        'trial-balance' => [
            'navigation' => [
                'title' => 'Balance générale',
                'group' => 'Rapports d\'audit',
            ],
            'actions' => [
                'export-excel' => 'Exporter vers Excel',
                'export-pdf'   => 'Exporter vers PDF',
            ],
            'filters' => [
                'date-range' => 'Période',
                'journals'   => 'Journaux',
            ],
        ],
        'partner-ledger' => [
            'navigation' => [
                'title' => 'Grand livre partenaires',
                'group' => 'Rapports partenaires',
            ],
            'actions' => [
                'export-excel' => 'Exporter Excel',
                'export-pdf'   => 'Exporter PDF',
            ],
            'filters' => [
                'date-range' => 'Période',
                'partners'   => 'Partenaires',
                'journals'   => 'Journaux',
            ],
        ],
        'aged-receivable' => [
            'navigation' => [
                'title' => 'Balance âgée clients',
                'group' => 'Rapports partenaires',
            ],
            'actions' => [
                'export-excel' => 'Exporter Excel',
                'export-pdf'   => 'Exporter PDF',
            ],
            'filters' => [
                'as-of'         => 'À la date du',
                'based-on'      => 'Basé sur',
                'period-length' => 'Durée de la période (jours)',
                'journals'      => 'Journaux',
                'partners'      => 'Partenaires',
                'entries'       => 'Écritures',
                'options'       => [
                    'due-date'       => 'Date d\'échéance',
                    'invoice-date'   => 'Date de facture',
                    'days-30'        => '30 jours',
                    'days-60'        => '60 jours',
                    'days-90'        => '90 jours',
                    'posted-entries' => 'Écritures comptabilisées',
                    'all-entries'    => 'Toutes les écritures',
                ],
            ],
        ],
        'aged-payable' => [
            'navigation' => [
                'title' => 'Balance âgée fournisseurs',
                'group' => 'Rapports partenaires',
            ],
            'actions' => [
                'export-excel' => 'Exporter Excel',
                'export-pdf'   => 'Exporter PDF',
            ],
            'filters' => [
                'as-of'         => 'À la date du',
                'based-on'      => 'Basé sur',
                'period-length' => 'Durée de la période (jours)',
                'journals'      => 'Journaux',
                'partners'      => 'Partenaires',
                'entries'       => 'Écritures',
                'options'       => [
                    'due-date'       => 'Date d\'échéance',
                    'invoice-date'   => 'Date de facture',
                    'days-30'        => '30 jours',
                    'days-60'        => '60 jours',
                    'days-90'        => '90 jours',
                    'posted-entries' => 'Écritures comptabilisées',
                    'all-entries'    => 'Toutes les écritures',
                ],
            ],
        ],
        'multi-currency' => [
            'navigation'       => [
                'title' => 'Multidevise',
                'group' => 'Rapports d\'audit',
            ],
            'actions'          => [
                'export-excel' => 'Exporter vers Excel',
            ],
            'filters'          => [
                'date-range'     => 'Période',
                'side'           => 'Documents',
                'sales'          => 'Ventes (factures et avoirs)',
                'purchases'      => 'Achats (factures fournisseurs et remboursements)',
                'currency'       => 'Devise',
                'all-currencies' => 'Toutes les devises',
            ],
            'note'             => 'Les montants en :base utilisent le taux de change de chaque document à sa comptabilisation, sauf si une colonne indique le taux du jour.',
            'empty'            => 'Aucune facture comptabilisée sur cette période.',
            'documents-count'  => '{1} 1 document|[2,*] :count documents',
            'company-currency' => 'Devise de la société',
            'figures'          => [
                'invoiced' => 'Facturé',
                'received' => 'Encaissé',
                'open'     => 'Restant dû',
            ],
            'average-rate'     => 'Taux moyen : :rate',
            'sections'         => [
                'by-currency' => 'Par devise',
                'exchange'    => 'Gains et pertes de change comptabilisés',
                'documents'   => 'Documents',
            ],
            'columns'          => [
                'currency'      => 'Devise',
                'invoiced'      => 'Facturé',
                'average-rate'  => 'Taux moyen',
                'invoiced-base' => 'Facturé en :base',
                'open'          => 'Restant dû',
                'open-base'     => 'Restant dû en :base (comptabilisé)',
                'open-today'    => 'Restant dû en :base (aujourd\'hui)',
                'difference'    => 'Écart',
                'number'        => 'Numéro',
                'date'          => 'Date',
                'contact'       => 'Contact',
                'amount'        => 'Montant',
                'rate'          => 'Taux',
                'base-amount'   => 'En :base',
                'status'        => 'Statut',
            ],
            'totals'           => [
                'total' => 'Total en :base',
            ],
            'today-note'       => 'La valeur du jour utilise le dernier taux enregistré. Une devise sans taux affiche — et n\'entre pas dans ce total.',
            'exchange'         => [
                'gains'  => 'Gains',
                'losses' => 'Pertes',
                'net'    => 'Net',
            ],
            'documents-limit'  => 'Affichage des :count derniers documents. Les totaux ci-dessus les comptent tous.',
        ],
    ],
];
