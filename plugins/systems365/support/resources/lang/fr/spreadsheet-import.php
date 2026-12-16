<?php

return [
    'errors' => [
        'unknown-source'  => 'Cette source de fichier n\'est pas prise en charge.',
        'empty'           => 'Le fichier est vide.',
        'no-columns'      => 'Aucune colonne connue n\'a été trouvée dans la première ligne. Colonnes attendues : :columns.',
        'missing-columns' => 'Ces colonnes obligatoires manquent : :columns.',
        'max-rows'        => 'Seules les :max premières lignes ont été lues. Divisez le fichier et importez le reste.',
        'formula'         => 'Ligne :row : la cellule :column commence comme une formule de tableur et n\'a pas été importée.',
        'row'             => 'Ligne :row : :reason',
    ],

    'action' => [
        'label'          => 'Importer',
        'heading'        => 'Importer depuis un tableur',
        'description'    => 'Importez un modèle DEKA, un export ERPNext ou un export Odoo (CSV ou Excel), jusqu\'à :max lignes. Les lignes en erreur sont ignorées et listées par numéro.',
        'submit'         => 'Importer',
        'source'         => 'Le fichier provient de',
        'file'           => 'Fichier',
        'file-helper'    => 'Colonnes obligatoires : :columns.',
        'download-csv'   => 'Télécharger le modèle (CSV)',
        'download-excel' => 'Télécharger le modèle (Excel)',

        'sources' => [
            'deka'    => 'Modèle DEKA',
            'erpnext' => 'Export ERPNext',
            'odoo'    => 'Export Odoo',
        ],

        'notifications' => [
            'unreadable'       => 'Le fichier importé n\'a pas pu être lu.',
            'refused'          => 'Vous n\'êtes pas autorisé à importer ces enregistrements dans cette société.',
            'nothing-imported' => 'Rien n\'a été importé.',
            'imported'         => ':count enregistrement(s) importé(s).',
            'skipped'          => ':count ligne(s) ignorée(s) :',
            'more-errors'      => '… et :count de plus.',
        ],
    ],
];
