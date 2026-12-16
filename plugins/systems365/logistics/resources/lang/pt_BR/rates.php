<?php

return [
    'errors' => [
        'no-card'             => 'Nenhuma tabela de frete ativa é válida para este tipo de serviço na data de coleta.',
        'no-card-in-currency' => 'Nenhuma tabela de frete está na moeda do envio.',
        'no-line'             => 'Nenhum preço das tabelas de frete cobre este destino e este peso ou volume.',
        'no-product'          => 'A tabela de frete ":card" não tem produto de serviço desta empresa.',
    ],

    'charge' => [
        'action'           => 'Precificar pela tabela',
        'priced'           => 'Cobrança adicionada pela tabela de frete',
        'not-priced'       => 'Sem preço de tabela de frete',
        'description'      => ':product (:card, :zone)',
        'description-free' => ':product (:card, :zone, grátis acima do limite)',
        'everywhere'       => 'todos os destinos',
    ],

    'cards' => [
        'model'      => 'Tabela de frete',
        'navigation' => 'Tabelas de frete',

        'fields' => [
            'service-type'     => 'Tipo de serviço',
            'any-service-type' => 'Qualquer tipo de serviço',
            'basis'            => 'Cobrado por',
            'product'          => 'Faturado como',
            'product-helper'   => 'O produto de serviço com que a cobrança é faturada.',
            'currency'         => 'Moeda',
            'valid-from'       => 'Válida de',
            'valid-until'      => 'Válida até',
            'free-over'        => 'Grátis quando a mercadoria vale pelo menos',
            'free-over-helper' => 'Comparado ao valor declarado do envio. Deixe vazio para sempre cobrar.',
            'lines'            => 'Preços',
            'zone'             => 'Zona',
            'everywhere'       => 'Em todo lugar',
            'from'             => 'De (:unit)',
            'to'               => 'Até (:unit)',
            'to-helper'        => 'Vazio: sem limite superior.',
            'fixed-price'      => 'Preço fixo',
            'unit-price'       => 'Preço por :unit',
        ],
    ],

    'zones' => [
        'model'      => 'Zona de frete',
        'navigation' => 'Zonas de frete',

        'fields' => [
            'country'             => 'País',
            'state'               => 'Estado ou região',
            'zip-prefixes'        => 'CEPs que começam com',
            'zip-prefixes-helper' => 'Separe vários com vírgulas. Vazio: qualquer CEP.',
        ],
    ],
];
