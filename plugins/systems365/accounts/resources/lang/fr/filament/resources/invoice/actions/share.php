<?php

return [
    'menu' => 'Partager',
    'create' => 'Lien de partage',
    'heading' => 'Partager le lien de la facture',
    'generate' => 'Créer le lien',
    'warning' => 'Toute personne qui a le lien peut voir, imprimer et télécharger cette facture jusqu\'à son expiration. Envoyez-le uniquement au client.',
    'created' => 'Lien créé. Copiez-le maintenant : il ne sera plus affiché.',
    'copy' => 'Copier le lien',
    'whatsapp'      => 'Partager sur WhatsApp',
    'whatsapp-text' => 'Voici votre facture :number : :url',
    'disable' => 'Désactiver tous les liens',
    'disable-description' => 'Le ou les :count lien(s) actif(s) de cette facture cesseront de fonctionner immédiatement.',
    'disabled' => ':count lien(s) désactivé(s).',
    'expiry-out-of-range' => 'Choisissez une date d\'expiration après aujourd\'hui et au plus dans :days jours.',
    'refused' => 'Vous ne pouvez pas partager cette facture. Seule une facture client validée peut être partagée, par une personne autorisée à la modifier.',
    'fields' => [
        'expires-on' => 'Le lien expire le',
        'expires-on-help' => 'Au plus :days jours à partir d\'aujourd\'hui.',
    ],
    'history' => [
        'created' => ':name a créé un lien de partage valable jusqu’au :date.',
        'revoked' => ':name a désactivé :count lien(s) de partage.',
    ],
];
