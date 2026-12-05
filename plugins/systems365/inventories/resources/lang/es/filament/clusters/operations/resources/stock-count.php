<?php

return [
    'navigation' => [
        'title'  => 'Recuentos',
        'single' => 'Recuento',
    ],
    'form' => [
        'location'      => 'Almacén o ubicación',
        'location-help' => 'Se lista todo lo almacenado aquí y en las ubicaciones inferiores.',
        'counter'       => 'Contador',
        'scheduled-at'  => 'Fecha del recuento',
        'note'          => 'Nota',
    ],
    'infolist' => [
        'name'         => 'Recuento',
        'state'        => 'Estado',
        'kind'         => 'Tipo',
        'kinds'        => [
            'manual' => 'Manual',
            'cycle'  => 'Recuento cíclico',
        ],
        'location'     => 'Almacén o ubicación',
        'counter'      => 'Contador',
        'scheduled-at' => 'Fecha del recuento',
        'applied-by'   => 'Aplicado por',
        'applied-at'   => 'Aplicado el',
        'note'         => 'Nota',
    ],
    'table' => [
        'name'         => 'Recuento',
        'location'     => 'Almacén o ubicación',
        'counter'      => 'Contador',
        'scheduled-at' => 'Fecha del recuento',
        'lines'        => 'Líneas',
        'state'        => 'Estado',
    ],
    'actions' => [
        'cycle-counts' => [
            'label'       => 'Crear recuentos cíclicos',
            'description' => 'Lista los productos que toca contar según su clase A, B o C, un recuento por almacén. También se ejecuta cada mañana.',
            'done'        => '{0} No hay nada pendiente de contar.|{1} :count recuento cíclico creado.|[2,*] :count recuentos cíclicos creados.',
        ],
        'frequencies' => [
            'label'       => 'Frecuencia de recuento',
            'description' => 'Cada cuánto se cuenta cada clase. Las clases se calculan cada mes con las ventas de los últimos 12 meses: A es el 80 % del valor, B el 15 % siguiente, C el resto.',
            'a'           => 'Clase A cada',
            'b'           => 'Clase B cada',
            'c'           => 'Clase C cada',
            'days'        => 'días',
            'saved'       => 'Frecuencia guardada.',
        ],
        'start' => [
            'label' => 'Empezar a contar',
            'done'  => 'Recuento iniciado.',
        ],
        'print' => [
            'label' => 'Imprimir hoja de recuento',
        ],
        'submit' => [
            'label'       => 'Enviar',
            'description' => 'El recuento se cierra y espera a alguien autorizado para aplicarlo. Las líneas vacías no se cambian.',
            'done'        => 'Recuento enviado.',
        ],
        'apply' => [
            'label'       => 'Aplicar al inventario',
            'description' => 'Cada línea contada pasa a ser el inventario disponible, registrada como ajuste. Se tienen en cuenta los movimientos desde que empezó el recuento.',
            'done'        => 'Inventario actualizado con el recuento.',
        ],
        'cancel' => [
            'label' => 'Cancelar recuento',
            'done'  => 'Recuento cancelado.',
        ],
    ],
    'lines' => [
        'title'          => 'Líneas',
        'location'       => 'Ubicación',
        'product'        => 'Producto',
        'lot'            => 'Lote',
        'expected'       => 'Esperado',
        'counted'        => 'Contado',
        'difference'     => 'Diferencia',
        'applied'        => 'Aplicado',
        'counted-filter' => 'Contado',
        'add'            => [
            'label' => 'Añadir una línea',
        ],
    ],
    'sheet' => [
        'title'      => 'Hoja de recuento',
        'location'   => 'Almacén o ubicación',
        'counter'    => 'Contador',
        'date'       => 'Fecha',
        'place'      => 'Ubicación',
        'product'    => 'Producto',
        'lot'        => 'Lote',
        'unit'       => 'Unidad',
        'counted'    => 'Contado',
        'empty'      => 'No hay inventario aquí.',
        'counted-by' => 'Contado por (nombre y firma)',
        'checked-by' => 'Revisado por (nombre y firma)',
    ],
];
