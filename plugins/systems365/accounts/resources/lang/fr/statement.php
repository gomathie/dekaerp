<?php

return [
    'title'    => 'Relevé de compte client',
    'customer' => 'Client : :name',
    'as-of'    => 'Au :date',
    'currency' => 'Devise : :currency',
    'total'    => 'Total dû',
    'empty'    => 'Rien n\'est ouvert : ce client ne doit rien.',
    'ageing'   => 'Ancienneté',
    'note'     => 'Les factures augmentent le solde ; les avoirs et les paiements non encore lettrés le réduisent.',
    'file'     => 'releve-:name',

    'columns' => [
        'date'         => 'Date',
        'number'       => 'Numéro',
        'due'          => 'Échéance',
        'days-overdue' => 'Jours de retard',
        'amount'       => 'Montant',
        'balance'      => 'Solde dû',
    ],

    'buckets' => [
        'current'  => 'À échoir',
        'period_1' => '1–30 jours',
        'period_2' => '31–60 jours',
        'period_3' => '61–90 jours',
        'older'    => 'Plus de 90 jours',
        'total'    => 'Total',
    ],
];
