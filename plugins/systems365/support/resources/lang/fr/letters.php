<?php

return [
    'model-label'        => 'Lettre',
    'plural-model-label' => 'Lettres',
    'navigation'         => 'Lettres',
    'tabs'               => [
        'letters'   => 'Lettres',
        'templates' => 'Modèles',
    ],
    'actions'            => [
        'new-letter'   => 'Nouvelle lettre',
        'new-template' => 'Nouveau modèle',
        'download'     => 'Télécharger le PDF',
    ],
    'form'               => [
        'template'          => 'Partir d\'un modèle',
        'template-help'     => 'Remplit le type, l\'objet et le texte. Vous pouvez les modifier.',
        'type'              => 'Type',
        'date'              => 'Date',
        'subject'           => 'Objet',
        'template-name'     => 'Nom du modèle',
        'recipient-name'    => 'Destinataire',
        'recipient-address' => 'Adresse du destinataire',
        'body'              => 'Texte',
    ],
    'table'              => [
        'number' => 'Numéro',
    ],
    'pdf'                => [
        'to'   => 'À',
        'date' => 'Date',
    ],
    'refused'            => 'Vous ne pouvez pas gérer les lettres de cette entreprise.',
    'incomplete'         => 'Choisissez un type et saisissez un objet.',
    'template-not-found' => 'Ce modèle est introuvable dans cette entreprise.',
];
