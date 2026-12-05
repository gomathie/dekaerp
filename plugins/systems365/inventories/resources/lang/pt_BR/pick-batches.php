<?php

return [
    'pick-list' => [
        'empty' => 'Este lote não tem linhas para separar.',
    ],
    'errors' => [
        'membership-locked'  => 'As entregas só podem ser adicionadas enquanto o lote é um rascunho.',
        'not-draft'          => 'Somente um lote em rascunho pode ser iniciado.',
        'not-started'        => 'Inicie o lote antes de validá-lo.',
        'empty'              => 'Adicione pelo menos uma entrega.',
        'delivery-forbidden' => 'Você não tem permissão para validar esta entrega.',
        'not-ready'          => 'Esta entrega não está mais pronta para validação.',
        'cannot-cancel'      => 'Este lote não pode mais ser cancelado.',
        'already-validated'  => 'Uma entrega deste lote já foi validada, então o lote não pode ser cancelado.',
        'not-eligible'       => 'Somente uma entrega pronta deste armazém pode entrar no lote.',
        'already-batched'    => 'Esta entrega já está em um lote aberto.',
        'missing'            => 'Este lote não existe mais.',
        'not-allowed'        => 'Você não tem permissão para fazer isso.',
        'other-company'      => 'Este lote pertence a outra empresa.',
    ],
];
