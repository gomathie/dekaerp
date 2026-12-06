<?php

return [
    'label'       => 'Enregistrer une dépense',
    'heading'     => 'Enregistrer une dépense',
    'description' => 'Deux questions, et le bon formulaire s’ouvre. Ce qui compte, c’est quand vous payez, pas qui a fourni.',
    'submit'      => 'Ouvrir le formulaire',

    'kind' => [
        'label'   => 'De quoi s’agit-il ?',
        'stock'   => 'Marchandises pour le stock',
        'service' => 'Un service ou une charge courante',
        'hint'    => 'Les marchandises que vous vendez ou gardez en magasin vont sur une facture, pour entrer en stock. Électricité, loyer, carburant, réparations et crédit téléphonique sont des charges courantes.',
    ],

    'paid' => [
        'label' => 'L’avez-vous déjà payé ?',
        'yes'   => 'Oui, déjà payé',
        'no'    => 'Non, nous payons plus tard',
        'hint'  => 'Payé : une dépense, comptabilisée aussitôt. Pas payé : une facture, affichée comme due jusqu’au paiement.',
    ],
];
