<?php

return [
    'errors' => [
        'locked'                 => 'Cette demande a déjà été envoyée. Ses lignes ne peuvent plus changer.',
        'not-draft'              => 'Seule une demande en brouillon peut être envoyée pour approbation.',
        'not-submitted'          => 'Seule une demande en attente d’approbation peut être décidée.',
        'not-allowed'            => 'Vous n’êtes pas autorisé à faire cela.',
        'other-company'          => 'Cette demande appartient à une autre société.',
        'missing'                => 'Cette demande n’existe plus.',
        'cannot-cancel'          => 'Une demande satisfaite reste en l’état. Annulez le transfert ou le bon de commande.',
        'reason-required'        => 'Un refus doit indiquer un motif.',
        'warehouse'              => 'Choisissez un entrepôt de cette société.',
        'location'               => 'Choisissez un emplacement interne en dehors du stock de cet entrepôt.',
        'no-lines'               => 'Ajoutez au moins un produit.',
        'product'                => 'Chaque ligne doit avoir un produit de cette société.',
        'quantity'               => 'Chaque ligne doit avoir une quantité supérieure à zéro.',
        'no-internal-type'       => 'Cet entrepôt n’a pas de type de transfert interne, le stock ne peut donc pas être déplacé.',
        'vendor'                 => 'Choisissez un fournisseur de cette société.',
        'vendor-required'        => 'Choisissez le fournisseur du bon de commande.',
        'purchases-unavailable'  => 'Les achats ne sont pas disponibles pour cette société, le manque ne peut donc pas être commandé.',
        'cannot-order'           => 'Vous n’êtes pas autorisé à créer un bon de commande.',
        'no-receipt-type'        => 'Cet entrepôt n’a pas de type de réception, un bon de commande ne peut donc pas être préparé.',
        'no-currency'            => 'Cette société n’a pas de devise, un bon de commande ne peut donc pas être préparé.',
    ],
];
