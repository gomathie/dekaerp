<?php

return [
    'label'       => 'Mercadorias recebidas',
    'description' => 'Marcar todos os recebimentos abertos deste pedido como recebidos. O estoque aumenta na hora.',
    'on-confirm'  => 'Mercadorias recebidas agora (o estoque aumenta na hora)',
    'success'     => 'Mercadorias recebidas. O estoque foi atualizado.',

    'partial' => [
        'title' => 'Alguns recebimentos continuam abertos',
        'body'  => 'Estes recebimentos precisam de mais dados, como um número de lote ou de série, antes de serem recebidos: :receipts.',
    ],

    'errors' => [
        'not-confirmed' => 'Confirme o pedido antes de receber as mercadorias.',
        'not-allowed'   => 'Você não pode alterar este pedido de compra.',
    ],
];
