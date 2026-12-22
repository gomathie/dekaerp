<?php

return [
    'title'       => 'Tipo de negócio',
    'question'    => 'O que sua empresa fabrica?',
    'description' => 'Esta escolha prepara as telas necessárias. Escolher outra coisa depois não desliga nada.',
    'current'     => 'Sua empresa fabrica',
    'actions'     => [
        'choose' => [
            'label'        => 'Alterar',
            'helper'       => 'Os tipos que seu plano não inclui ficam em cinza. Peça ao suporte DEKA para adicioná-los.',
            'notification' => 'Salvo.',
        ],
    ],
    'types' => [
        'other' => 'Outra coisa',
    ],
    'errors' => [
        'other-company' => 'Você só pode alterar a sua própria empresa.',
        'not-allowed'   => 'Você não pode fazer isso.',
        'unknown'       => 'Escolha um dos tipos da lista.',
        'not-in-plan'   => 'Seu plano não inclui isto. Peça ao suporte DEKA para adicionar.',
    ],
];
