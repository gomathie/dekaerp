<?php

return [
    'pick-list' => [
        'empty' => 'Ce lot n’a aucune ligne à prélever.',
    ],
    'errors' => [
        'membership-locked'  => 'Les livraisons ne peuvent être ajoutées que tant que le lot est un brouillon.',
        'not-draft'          => 'Seul un lot en brouillon peut être démarré.',
        'not-started'        => 'Démarrez le lot avant de le valider.',
        'empty'              => 'Ajoutez au moins une livraison.',
        'delivery-forbidden' => 'Vous n’êtes pas autorisé à valider cette livraison.',
        'not-ready'          => 'Cette livraison n’est plus prête à être validée.',
        'cannot-cancel'      => 'Ce lot ne peut plus être annulé.',
        'already-validated'  => 'Une livraison de ce lot est déjà validée, le lot ne peut donc pas être annulé.',
        'not-eligible'       => 'Seule une livraison prête de cet entrepôt peut rejoindre le lot.',
        'already-batched'    => 'Cette livraison est déjà dans un lot ouvert.',
        'missing'            => 'Ce lot n’existe plus.',
        'not-allowed'        => 'Vous n’êtes pas autorisé à faire cela.',
        'other-company'      => 'Ce lot appartient à une autre société.',
    ],
];
