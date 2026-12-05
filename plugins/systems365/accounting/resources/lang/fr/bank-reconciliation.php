<?php

return [
    'statement-name' => 'Relevé du :from au :to',
    'entry-label'    => 'Ligne de relevé bancaire',

    'fields' => [
        'date'            => 'date',
        'amount'          => 'montant',
        'balance'         => 'solde',
        'opening-balance' => 'Solde d’ouverture',
        'closing-balance' => 'Solde de clôture',
    ],

    'errors' => [
        'not-allowed'            => 'Vous ne pouvez pas rapprocher ce compte bancaire.',
        'not-a-bank-journal'     => 'Choisissez un journal de banque ou de caisse.',
        'foreign-currency'       => 'Ce journal utilise une devise étrangère. Pour l’instant, seuls les comptes en devise de la société peuvent être rapprochés.',
        'missing-bank-account'   => 'Ce journal n’a pas de compte bancaire. Définissez d’abord son compte par défaut.',
        'empty-file'             => 'Le fichier ne contient aucune ligne de relevé.',
        'too-many-rows'          => 'Le fichier contient plus de :max lignes. Divisez-le en relevés plus petits.',
        'bad-row'                => 'Ligne :row : le champ :field est illisible. Vérifiez les numéros de colonnes et le format de date.',
        'already-reconciled'     => 'Cette ligne est déjà rapprochée.',
        'payment-does-not-match' => 'Ce paiement ne correspond pas à cette ligne : il doit être dans le même journal bancaire, du même montant et du même sens, et pas encore rapproché.',
        'expense-does-not-match' => 'Cette dépense ne correspond pas à cette ligne : elle doit être payée depuis le même compte bancaire, du même montant, à quelques jours de la ligne, et pas encore rapprochée.',
        'account-not-allowed'    => 'Ce compte ne peut pas être utilisé ici. Les comptes clients et fournisseurs se règlent en rapprochant un paiement.',
        'not-template'           => 'Un fichier Excel doit utiliser le modèle de relevé DEKA. Téléchargez-le depuis cette fenêtre, ou importez le fichier de votre banque en CSV.',
        'template-value'         => 'Ligne :row : :field est illisible. Écrivez les montants avec un point et sans symbole monétaire, par exemple 1250.50.',
        'template-date'          => 'Ligne :row : écrivez la date au format AAAA-MM-JJ, par exemple 2026-11-30.',
        'template-required'      => 'Ligne :row : la date, le libellé et une entrée ou une sortie sont obligatoires.',
        'template-both'          => 'Ligne :row : mettez le montant dans Money in ou dans Money out, pas dans les deux.',
        'template-formula'       => 'Ligne :row : :column commence par un caractère que les tableurs exécutent comme une formule. Supprimez-le et importez à nouveau.',
        'template-currency'      => 'Ce relevé est en :file, mais le compte bancaire est en :journal. Importez-le dans un compte en :file.',
        'template-unbalanced'    => 'Le relevé ne s’équilibre pas : solde d’ouverture :opening plus entrées :in moins sorties :out donne :computed, mais le solde de clôture est :closing (écart :difference).',
        'nothing-new'            => 'Toutes les lignes de ce fichier sont déjà importées : leurs références figurent déjà sur ce compte bancaire.',
    ],
];
