<?php

return [
    'title'             => 'Valorisation des stocks',
    'no-company'        => 'Aucune société sélectionnée',
    'method'            => 'Méthode',
    'periodic'          => 'Périodique : les achats sont une charge à la facture',
    'perpetual'         => 'Permanente : la valeur du stock suit les marchandises',
    'since'             => 'Depuis le :date',
    'movements'         => 'Mouvements valorisés',
    'value'             => 'Valeur du stock',
    'explain-periodic'  => "Les achats sont comptés en charge à la saisie de la facture. Le résultat n'est juste que les mois où le stock reste stable.",
    'explain-perpetual' => 'Chaque réception, livraison, inventaire et mise au rebut enregistre sa valeur et une écriture dans le journal de valorisation des stocks. Les livraisons comptabilisent le coût des ventes : enregistrez une livraison pour chaque vente de marchandises.',
    'switch'            => [
        'label'             => 'Passer en inventaire permanent',
        'description'       => "Enregistre la valeur du stock actuel, au prix de revient de chaque produit, contre le compte d'ouverture, puis valorise chaque mouvement à partir de maintenant. Cette page ne permet pas de revenir en arrière.",
        'valuation'         => 'Compte de valorisation des stocks',
        'input'             => "Compte d'attente de stock (réceptions)",
        'cost'              => 'Compte de coût des marchandises vendues',
        'opening'           => "Compte d'ouverture",
        'opening-help'      => "En général le compte de capitaux propres des soldes d'ouverture ; le stock actuel a déjà été compté en charge les mois précédents.",
        'opening-date'      => "Date de l'écriture d'ouverture",
        'opening-date-help' => "Aujourd'hui pour un nouveau départ. Pour corriger un achat passé en charge, prenez la date de cette facture et choisissez son compte de charge ci-dessus.",
        'no-company'        => "Choisissez d'abord une société : le changement s'applique à la société active.",
        'done'              => "C'est fait. :count produits valorisés à l'ouverture.",
        'refused'           => 'Seul un Super Admin actif peut changer la valorisation des stocks.',
    ],
];
