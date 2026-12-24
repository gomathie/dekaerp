<?php

return [
    'title'        => 'Rastreamento da remessa',
    'loading'      => 'Carregando sua remessa…',
    'shipment'     => 'Remessa :number',
    'reference'    => 'Sua referência: :reference',
    'eta'          => 'Entrega prevista: :date',
    'delivered-at' => 'Entregue em :date',
    'history'      => 'Andamento',
    'no-history'   => 'Nenhum andamento registrado ainda.',

    'unavailable' => [
        'title'   => 'Rastreamento indisponível',
        'message' => 'Este link de rastreamento não é válido ou expirou. Peça um novo ao remetente.',
    ],

    'mail' => [
        'track' => 'Rastrear sua remessa',
    ],

    'notices' => [
        'eta' => 'Entrega prevista: :date.',

        'dispatched' => [
            'title' => 'Sua remessa :number está a caminho',
            'body'  => ':company despachou sua remessa :number.',
        ],

        'out-for-delivery' => [
            'title' => 'Sua remessa :number saiu para entrega',
            'body'  => 'Sua remessa :number de :company saiu para entrega.',
        ],

        'delivered' => [
            'title' => 'Sua remessa :number foi entregue',
            'body'  => 'Sua remessa :number de :company foi entregue.',
        ],

        'failed' => [
            'title' => 'Não conseguimos entregar sua remessa :number',
            'body'  => ':company não conseguiu entregar sua remessa :number. Entrarão em contato para combinar a entrega.',
        ],
    ],

    'actions' => [
        'share' => [
            'label'        => 'Link de rastreamento',
            'heading'      => 'Criar um link de rastreamento?',
            'description'  => 'Quem tiver o link vê o status e o andamento desta remessa, nunca seus valores, carga ou notas. Ele vale por :days dias. Copie-o agora: ele é mostrado só uma vez.',
            'notification' => 'Link de rastreamento criado. Copie-o agora: ele é mostrado só uma vez.',
            'whatsapp'      => 'Compartilhar no WhatsApp',
            'whatsapp-text' => 'Acompanhe sua entrega :reference aqui: :url',
        ],
    ],
];
