<?php

return [
    'title'       => 'Type d’activité',
    'question'    => 'Que fabrique votre entreprise ?',
    'description' => 'Ce choix prépare les écrans nécessaires. Choisir autre chose plus tard ne désactive rien.',
    'current'     => 'Votre entreprise fabrique',
    'actions'     => [
        'choose' => [
            'label'        => 'Modifier',
            'helper'       => 'Les types absents de votre formule sont grisés. Demandez au support DEKA de les ajouter.',
            'notification' => 'Enregistré.',
        ],
    ],
    'types' => [
        'other' => 'Autre chose',
    ],
    'errors' => [
        'other-company' => 'Vous ne pouvez modifier que votre propre entreprise.',
        'not-allowed'   => 'Vous ne pouvez pas faire cela.',
        'unknown'       => 'Choisissez un des types proposés.',
        'not-in-plan'   => 'Votre formule ne comprend pas ce type. Demandez au support DEKA de l’ajouter.',
    ],
];
