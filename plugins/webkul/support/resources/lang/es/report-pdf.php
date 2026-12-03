<?php

return [
    'export-pdf'  => 'Exportar a PDF',
    'filters'     => 'Filtros: :filters',
    'no-filters'  => 'Filtros: ninguno, todos los registros',
    'printed'     => 'Impreso el :date por :user',
    'page'        => 'Página',
    'total'       => 'Total',
    'group-total' => ':group: subtotal',
    'empty'       => 'Ningún registro coincide con estos filtros.',
    'yes'         => 'Sí',

    'too-many' => [
        'title' => 'Demasiadas filas para un solo PDF',
        'body'  => 'Este informe tiene :count filas y un PDF admite hasta :max. Ajuste los filtros o use Exportar a Excel, que no tiene límite.',
    ],

    'on-demand' => [
        'show'             => 'Mostrar informe',
        'heading'          => 'Elija qué ver y muestre el informe',
        'description'      => 'Indique el período y los demás filtros arriba, elija una agrupación si la necesita y pulse Mostrar informe. Exporte a Excel o PDF una vez mostrado.',
        'form-description' => 'Indique el período y los demás filtros arriba y pulse Mostrar informe. Exporte a Excel o PDF una vez mostrado. Al cambiar un filtro, vuelva a mostrarlo.',
    ],
];
