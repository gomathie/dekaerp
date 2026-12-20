<?php

return [
    'note-state' => [
        'open'      => 'Ouverte',
        'used'      => 'Ajoutée aux étapes',
        'dismissed' => 'Écartée',
    ],

    'checks' => [
        'mark'             => 'Marquer comme toujours correcte',
        'mark-heading'     => 'Cette procédure est-elle toujours correcte ?',
        'mark-description' => 'La prochaine vérification est comptée à partir d\'aujourd\'hui.',
        'marked'           => 'Marquée comme toujours correcte.',
        'not-allowed'      => 'Seul le responsable ou un éditeur peut marquer cette procédure comme vérifiée.',
        'not-published'    => 'Seule une procédure publiée peut être vérifiée.',
        'checked-by'       => 'Vérifiée par :name le :date',
        'checked-on'       => 'Vérifiée le :date',
    ],

    'notes' => [
        'add'             => 'Ajouter une note',
        'add-heading'     => 'Ajouter une note à cette étape',
        'add-description' => 'Dites aux éditeurs ce que vous avez appris sur le terrain. Ils décident si cela entre dans les étapes.',
        'send'            => 'Envoyer la note',
        'body'            => 'Que doivent savoir les éditeurs ?',
        'photo'           => 'Photo (facultative)',
        'sent'            => 'Merci. Les éditeurs verront votre note.',
        'not-allowed'     => 'Vous ne pouvez pas ajouter de notes à cette procédure.',
        'archived'        => 'Cette procédure est archivée et n\'accepte plus de notes.',
        'not-editor'      => 'Seul un éditeur de cette entreprise peut traiter les notes de terrain.',
        'not-found'       => 'Cette note n\'existe plus.',
        'already-handled' => 'Cette note a déjà été traitée.',
        'body-length'     => 'Écrivez une note de :max caractères au plus.',
        'too-many'        => 'Vous avez ajouté beaucoup de notes au cours de la dernière heure. Réessayez plus tard.',
        'title'           => 'Notes de terrain (:count)',
        'someone'         => 'Quelqu\'un',
        'on-step'         => 'Sur l\'étape :step',
        'on-procedure'    => 'Sur la procédure',
        'view-photo'      => 'Voir la photo',
        'use'             => 'Ajouter aux étapes',
        'dismiss'         => 'Écarter',
        'dismiss-heading' => 'Écarter cette note ?',
        'dismissed'       => 'Note écartée.',
    ],

    'overview' => [
        'label'             => 'Procédures',
        'overdue'           => 'Vérifications en retard',
        'due-soon'          => 'Vérifications cette semaine',
        'notes'             => 'Notes de terrain à revoir',
        'attention-overdue' => '{1} :count procédure à vérifier en retard|[0,*] :count procédures à vérifier en retard',
        'attention-notes'   => '{1} :count note de terrain à revoir|[0,*] :count notes de terrain à revoir',
    ],

    'review' => [
        'title'   => 'À revoir',
        'overdue' => 'Vérification en retard',
        'notes'   => '{1} :count note de terrain|[0,*] :count notes de terrain',
    ],
];
