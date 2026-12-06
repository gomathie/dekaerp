<?php

return [
    'errors' => [
        'locked'                 => 'Esta solicitação já foi enviada. As linhas não podem mais mudar.',
        'not-draft'              => 'Somente um rascunho pode ser enviado para aprovação.',
        'not-submitted'          => 'Somente uma solicitação aguardando aprovação pode ser decidida.',
        'not-allowed'            => 'Você não tem permissão para fazer isso.',
        'other-company'          => 'Esta solicitação pertence a outra empresa.',
        'missing'                => 'Esta solicitação não existe mais.',
        'cannot-cancel'          => 'Uma solicitação atendida permanece assim. Cancele a transferência ou o pedido de compra.',
        'reason-required'        => 'Uma recusa precisa de um motivo.',
        'warehouse'              => 'Escolha um armazém desta empresa.',
        'location'               => 'Escolha um local interno fora do estoque deste armazém.',
        'no-lines'               => 'Adicione pelo menos um produto.',
        'product'                => 'Cada linha precisa de um produto desta empresa.',
        'quantity'               => 'Cada linha precisa de uma quantidade maior que zero.',
        'no-internal-type'       => 'Este armazém não tem um tipo de transferência interna, então o estoque não pode ser movido.',
        'vendor'                 => 'Escolha um fornecedor desta empresa.',
        'vendor-required'        => 'Escolha o fornecedor do pedido de compra.',
        'purchases-unavailable'  => 'Compras não está disponível para esta empresa, então a falta não pode ser pedida.',
        'cannot-order'           => 'Você não tem permissão para criar um pedido de compra.',
        'no-receipt-type'        => 'Este armazém não tem um tipo de recebimento, então um pedido de compra não pode ser preparado.',
        'no-currency'            => 'Esta empresa não tem moeda, então um pedido de compra não pode ser preparado.',
    ],
];
