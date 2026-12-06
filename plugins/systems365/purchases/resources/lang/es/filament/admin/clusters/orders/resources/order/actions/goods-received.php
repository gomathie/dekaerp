<?php

return [
    'label'       => 'Mercancía recibida',
    'description' => 'Marcar como recibidas todas las recepciones abiertas de este pedido. El stock aumenta al instante.',
    'on-confirm'  => 'Mercancía recibida ahora (el stock aumenta al instante)',
    'success'     => 'Mercancía recibida. El stock está actualizado.',

    'partial' => [
        'title' => 'Algunas recepciones siguen abiertas',
        'body'  => 'Estas recepciones necesitan más datos, como un número de lote o de serie, antes de recibirse: :receipts.',
    ],

    'errors' => [
        'not-confirmed' => 'Confirme el pedido antes de recibir la mercancía.',
        'not-allowed'   => 'No puede modificar este pedido de compra.',
    ],
];
