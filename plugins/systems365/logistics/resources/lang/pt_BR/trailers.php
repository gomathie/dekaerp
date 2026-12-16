<?php

return [
    'fields' => [
        'trailer'      => 'Reboque',
        'trailer-help' => 'Opcional. Sua capacidade é somada à do veículo.',
        'loading-dock' => 'Doca de carregamento',
    ],

    'refusals' => [
        'vehicle-is-trailer' => ':vehicle é um reboque. Escolha um veículo que rode e adicione o reboque à parte.',
        'not-a-trailer'      => 'O reboque escolhido não é um reboque ativo desta empresa.',
    ],
];
