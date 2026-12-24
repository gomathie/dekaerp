<?php

// Driver phone API (2026-12-23).
return [
    'errors' => [
        'not-your-trip'    => 'Esta viagem não é sua.',
        'trip-closed'      => 'Esta viagem está concluída ou cancelada.',
        'stop-not-on-trip' => 'Esta parada não está na sua viagem.',
        'no-vehicle'       => 'Esta viagem não tem veículo.',
    ],
    'problem' => [
        'at'    => '(visto às :time)',
        'note'  => 'Problema informado pelo motorista (:kind): :description',
        'kinds' => [
            'breakdown' => 'Avaria',
            'accident' => 'Acidente',
            'damage' => 'Dano',
            'delay' => 'Atraso',
            'road' => 'Problema na estrada',
            'other' => 'Outro',
        ],
    ],
];
