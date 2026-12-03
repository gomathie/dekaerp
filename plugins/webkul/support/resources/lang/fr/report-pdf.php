<?php

return [
    'export-pdf'  => 'Exporter vers PDF',
    'filters'     => 'Filtres : :filters',
    'no-filters'  => 'Filtres : aucun, tous les enregistrements',
    'printed'     => 'Imprimé le :date par :user',
    'page'        => 'Page',
    'total'       => 'Total',
    'group-total' => ':group : sous-total',
    'empty'       => 'Aucun enregistrement ne correspond à ces filtres.',
    'yes'         => 'Oui',

    'too-many' => [
        'title' => 'Trop de lignes pour un seul PDF',
        'body'  => 'Ce rapport compte :count lignes et un PDF en contient au plus :max. Affinez les filtres, ou utilisez Exporter vers Excel, qui n\'a pas de limite.',
    ],

    'on-demand' => [
        'show'             => 'Afficher le rapport',
        'heading'          => 'Choisissez ce que vous voulez voir, puis affichez le rapport',
        'description'      => 'Réglez la période et les autres filtres ci-dessus, choisissez un regroupement si besoin, puis cliquez sur Afficher le rapport. Exportez en Excel ou PDF une fois affiché.',
        'form-description' => 'Réglez la période et les autres filtres ci-dessus, puis cliquez sur Afficher le rapport. Exportez en Excel ou PDF une fois affiché. Modifier un filtre demande de l’afficher à nouveau.',
    ],
];
