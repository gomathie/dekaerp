<?php

return [
    'opened-at-cutover' => 'Ouvert lors de la bascule (importé), déjà :state.',

    'errors' => [
        'finished'             => 'Ligne :row : le travail est terminé ou annulé. Seul le travail en cours est repris.',
        'unknown-state'        => 'Ligne :row : « :state » n\'est pas un état possible pour un travail en cours (:states).',
        'unknown-customer'     => 'Ligne :row : aucun contact nommé « :customer » n\'a été trouvé dans cette société.',
        'ambiguous-customer'   => 'Ligne :row : plusieurs contacts correspondent à « :customer ». Utilisez plutôt leur référence.',
        'duplicate'            => 'Ligne :row : une expédition d\'ouverture avec la référence :reference existe déjà pour ce client.',
        'unknown-service-type' => 'Ligne :row : aucun type de service nommé « :type » n\'a été trouvé.',
    ],
];
