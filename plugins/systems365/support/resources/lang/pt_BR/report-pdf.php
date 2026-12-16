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

    'period' => [
        'label'     => 'Período',
        'indicator' => 'Período: de :from a :until',
    ],

    'on-demand' => [
        'show'             => 'Gerar relatório',
        'heading'          => 'Escolha os filtros e gere o relatório',
        'description'      => 'Defina o período e os outros filtros acima, escolha um agrupamento se quiser e clique em Gerar relatório. Exporte para Excel ou PDF depois de gerado.',
        'form-description' => 'Defina o período e os outros filtros acima e clique em Gerar relatório. Exporte para Excel ou PDF depois de gerado. Ao mudar um filtro, gere-o novamente.',
    ],
];
