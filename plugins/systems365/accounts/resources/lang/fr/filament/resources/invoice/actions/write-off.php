<?php

return [
    'label'           => 'Passer en perte',
    'heading'         => 'Passer le solde en perte',
    'description'     => 'Le solde de :amount est soldé sur :account et la facture est marquée payée. Impossible pour une partie du solde seulement.',
    'done'            => 'Solde passé en perte.',
    'reason-required' => 'Indiquez un motif. Il est conservé dans l\'historique de la facture.',
    'reason-too-long' => 'Le motif peut contenir au plus :max caractères.',
    'refused'         => 'Vous ne pouvez pas passer cette facture en perte. Seul un administrateur de la société le peut, et seulement pour une facture comptabilisée avec un solde dû.',
    'no-account'      => 'Choisissez d\'abord le compte de pertes de cette société sur la fiche société (Compte de pertes sur créances).',
    'no-journal'      => 'Cette société n\'a pas de journal des opérations diverses pour enregistrer la perte. Ajoutez-en un dans la configuration comptable.',
    'nothing-due'     => 'Il ne reste rien à passer en perte sur cette facture.',
    'not-settled'     => 'La passation en perte n\'a pas soldé la facture ; rien n\'a été enregistré.',
    'entry-label'     => 'Perte sur :number',
    'history'         => ':name a passé :amount en perte. Motif : :reason',

    'fields' => [
        'date'   => 'Date',
        'reason' => 'Motif',
    ],
];
