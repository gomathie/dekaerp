<?php

return [
    'export-pdf'  => 'Exportar para PDF',
    'filters'     => 'Filtros: :filters',
    'no-filters'  => 'Filtros: nenhum, todos os registros',
    'printed'     => 'Impresso em :date por :user',
    'page'        => 'Página',
    'total'       => 'Total',
    'group-total' => ':group: subtotal',
    'empty'       => 'Nenhum registro corresponde a estes filtros.',
    'yes'         => 'Sim',

    'too-many' => [
        'title' => 'Linhas demais para um único PDF',
        'body'  => 'Este relatório tem :count linhas e um PDF comporta até :max. Refine os filtros ou use Exportar para Excel, que não tem limite.',
    ],

    'on-demand' => [
        'show'             => 'Mostrar relatório',
        'heading'          => 'Escolha o que ver e mostre o relatório',
        'description'      => 'Defina o período e os outros filtros acima, escolha um agrupamento se quiser e clique em Mostrar relatório. Exporte para Excel ou PDF depois de exibido.',
        'form-description' => 'Defina o período e os outros filtros acima e clique em Mostrar relatório. Exporte para Excel ou PDF depois de exibido. Ao mudar um filtro, mostre-o novamente.',
    ],
];
