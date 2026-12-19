<?php

return [
    'navigation' => 'Parcours',
    'new'        => 'Nouveau parcours',

    'form' => [
        'name'            => 'Nom',
        'description'     => 'À quoi sert ce parcours',
        'procedures'      => 'Procédures, dans l\'ordre',
        'procedures-help' => 'Procédures publiées uniquement. Faites glisser pour changer l\'ordre.',
        'procedure'       => 'Procédure',
        'add-procedure'   => 'Ajouter une procédure',
        'roles'           => 'Rôles',
        'roles-help'      => 'Toutes les personnes de cette entreprise ayant l\'un de ces rôles.',
        'users'           => 'Personnes',
    ],

    'table' => [
        'name'       => 'Parcours',
        'procedures' => 'Procédures',
        'people'     => 'Attribué à',
        'empty'      => 'Aucun parcours pour l\'instant.',
    ],

    'team' => [
        'title'       => 'Progression de l\'équipe',
        'person'      => 'Personne',
        'progress'    => ':done sur :total',
        'started'     => 'Commencé le :date',
        'not-started' => 'Pas commencé',
        'no-access'   => 'Pas d\'accès aux procédures',
        'nobody'      => 'Personne n\'est encore attribué.',
    ],

    'library' => [
        'your-training' => 'Votre formation',
        'team-training' => 'Formation de l\'équipe',
        'progress'      => ':done sur :total lues',
        'next'          => 'Suivante : :title',
        'finished'      => 'Terminé',
        'people'        => '{1} :count personne|[0,*] :count personnes',
        'manage'        => 'Gérer les parcours',
    ],

    'read' => [
        'confirm'   => 'J\'ai lu cette procédure',
        'confirmed' => 'Merci. Votre lecture est enregistrée.',
        'already'   => 'Vous avez lu cette version.',
    ],

    'saved'   => 'Parcours enregistré.',
    'deleted' => 'Parcours supprimé.',

    'dropped-title' => 'Certaines personnes ou certains rôles ont été écartés',
    'dropped'       => 'Ils ne peuvent plus être attribués ici : :names. Enregistrez le parcours pour les retirer.',

    'errors' => [
        'not-allowed'         => 'Vous ne pouvez pas gérer les parcours de formation de cette entreprise.',
        'track-not-found'     => 'Ce parcours n\'existe plus.',
        'name'                => 'Donnez au parcours un nom de 255 caractères au plus.',
        'description'         => 'Limitez la description à 2000 caractères.',
        'too-many'            => 'C\'est trop pour un seul parcours.',
        'procedure-not-found' => 'Choisissez uniquement des procédures publiées de cette entreprise.',
        'role-not-found'      => 'Choisissez uniquement des rôles présents dans cette entreprise.',
        'user-not-member'     => 'Choisissez uniquement des membres actifs de cette entreprise.',
        'not-in-track'        => 'Cette procédure ne fait partie d\'aucun de vos parcours.',
        'changed'             => 'Cette procédure a changé pendant votre lecture. Relisez-la, puis confirmez.',
    ],
];
