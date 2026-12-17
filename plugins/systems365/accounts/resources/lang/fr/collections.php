<?php

return [
    'verify' => 'Vérifier Mobile Money',
    'errors' => [
        'no-cash-journal'     => 'Cette société n\'a pas de journal de caisse.',
        'no-momo-journal'     => 'Cette société n\'a pas de journal Mobile Money.',
        'no-general-journal'  => 'Cette société n\'a pas de journal général.',
        'no-receivable'       => 'Cette société n\'a pas de compte client pour le manquant du chauffeur.',
        'reference-required'  => 'Saisissez la référence Mobile Money.',
        'reference-used'      => 'Cette référence Mobile Money est déjà vérifiée dans cette société.',
        'not-pending'         => 'Seul un paiement Mobile Money en attente peut être vérifié.',
        'not-allowed'         => 'Vous ne pouvez pas vérifier Mobile Money.',
        'other-company'       => 'Cet enregistrement appartient à une autre société.',
        'invoice-missing'     => 'La facture de ce paiement est introuvable.',
        'payment-not-found'   => 'Le paiement n\'a pas pu être rattaché à cet encaissement. Rien n\'a été enregistré ; réessayez.',
        'pending-not-posted'  => 'Un paiement Mobile Money en attente ne peut pas être confirmé tant qu\'un caissier ne l\'a pas vérifié.',
    ],
];
