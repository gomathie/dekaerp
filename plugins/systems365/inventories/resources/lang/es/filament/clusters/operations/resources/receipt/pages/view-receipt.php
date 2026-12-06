<?php

return [
    'header-actions' => [
        'import' => [
            'label'          => 'Importar números de lote o serie',
            'heading'        => 'Importar números de lote o serie',
            'description'    => 'Elija una línea con seguimiento y pegue filas o cargue un archivo CSV/XLS/XLSX de hasta 2 MiB. Máximo: :max filas. Los números existentes se conservan.',
            'submit'         => 'Importar números',
            'line'           => 'Línea de recepción',
            'paste'          => 'Pegar filas',
            'paste-help'     => 'Una fila por número: number, quantity, expiration_date. El encabezado es opcional.',
            'file'           => 'Hoja de cálculo',
            'template-csv'   => 'Descargar plantilla CSV',
            'template-excel' => 'Descargar plantilla Excel',
            'unreadable'     => 'No se pudo leer el archivo cargado.',
            'title'          => 'Números importados',
            'success'        => ':count filas importadas en :line. Cantidad numerada total: :quantity :unit.',
            'over'           => 'Recepción excedida: :over :unit por encima del plan de :planned :unit. La recepción sigue abierta.',
        ],

        'print' => [
            'label' => 'Imprimir',
        ],

        'delete' => [
            'notification' => [
                'success' => [
                    'title' => 'Recepción eliminada',
                    'body'  => 'La recepción ha sido eliminada correctamente.',
                ],

                'error' => [
                    'title' => 'No se pudo eliminar la recepción',
                    'body'  => 'La recepción no puede eliminarse porque está en uso actualmente.',
                ],
            ],
        ],
    ],
];
