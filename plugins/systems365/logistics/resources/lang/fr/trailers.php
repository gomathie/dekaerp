<?php

return [
    'fields' => [
        'trailer'      => 'Remorque',
        'trailer-help' => 'Facultatif. Sa capacité s’ajoute à celle du véhicule.',
        'loading-dock' => 'Quai de chargement',
    ],

    'refusals' => [
        'vehicle-is-trailer' => ':vehicle est une remorque. Choisissez un véhicule qui roule, et ajoutez la remorque à part.',
        'not-a-trailer'      => 'La remorque choisie n’est pas une remorque active de cette société.',
    ],
];
