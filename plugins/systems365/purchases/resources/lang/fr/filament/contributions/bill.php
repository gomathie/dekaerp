<?php

return [
    'linked-order' => [
        'label' => 'Bon de commande',
    ],

    'goods' => [
        'label'    => 'Marchandises',
        'waiting'  => 'En attente de réception',
        'received' => 'Reçues',
        'confirm'  => 'Marquer les marchandises du bon de commande de cette facture comme reçues. Le stock augmente aussitôt.',
    ],

    'landed-cost' => [
        'label'       => 'Ajouter au coût du stock',
        'heading'     => 'Ajouter fret, droits ou dédouanement au coût du stock',
        'description' => 'Les frais choisis sont répartis entre les marchandises reçues sur les expéditions choisies, selon leur valeur. Les marchandises encore en stock coûtent plus ; celles déjà vendues s’ajoutent au coût des marchandises vendues.',
        'lines'       => 'Frais de cette facture',
        'orders'      => 'Expédition (bon de commande)',
        'orders-hint' => 'Chaque expédition porte son propre fret, ses droits et son dédouanement. La commande de cette facture est présélectionnée.',
        'submit'      => 'Ajouter au coût du stock',
        'done'        => 'Ajouté au coût du stock.',
        'applied'     => 'Ajouté au coût du stock',
        'entry'       => 'Coût d’approche :bill → :orders',
        'reversed'    => 'Coût d’approche de :bill annulé',

        'split-for'           => 'Répartir :charge',
        'split-label'         => 'Répartir',
        'description-expense' => 'Ce paiement (droits, frais de port) est réparti entre les marchandises reçues sur les expéditions choisies. Les marchandises encore en stock coûtent plus ; celles déjà vendues s’ajoutent au coût des marchandises vendues.',

        'split' => [
            'value'    => 'Selon la valeur',
            'quantity' => 'Selon la quantité',
            'weight'   => 'Selon le poids',
            'equal'    => 'À parts égales',
        ],

        'summary' => [
            'title'          => 'Coût d’approche',
            'charge'         => 'Frais',
            'split'          => 'Réparti',
            'amount'         => 'Montant',
            'total'          => 'Coût d’approche total',
            'product'        => 'Produit',
            'quantity'       => 'Reçu',
            'goods-unit'     => 'Marchandise par unité',
            'landed-unit'    => 'Approche par unité',
            'total-unit'     => 'Coût par unité',
            'shipment-total' => 'Total de l’expédition',
        ],

        'errors' => [
            'not-available'         => 'Les coûts d’approche demandent une facture fournisseur confirmée dans une société qui valorise le stock au fil des mouvements.',
            'not-allowed'           => 'Vous ne pouvez pas modifier cette facture.',
            'no-lines'              => 'Choisissez au moins un frais de cette facture qui n’est pas encore dans le coût du stock.',
            'no-orders'             => 'Choisissez une expédition avec des marchandises reçues.',
            'not-available-expense' => 'Les coûts d’approche demandent une dépense comptabilisée dans une société qui valorise le stock au fil des mouvements.',
            'not-allowed-expense'   => 'Vous ne pouvez pas modifier cette dépense.',
            'no-weight'             => 'Les expéditions choisies n’ont pas de poids produit. Saisissez les poids sur les produits, ou répartissez autrement.',
            'no-goods'              => 'Les expéditions choisies n’ont aucune marchandise reçue avec une valeur sur laquelle répartir le coût.',
        ],
    ],
];
