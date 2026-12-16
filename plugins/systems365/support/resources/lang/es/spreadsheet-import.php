<?php

return [
    'errors' => [
        'unknown-source'  => 'Este origen de archivo no es compatible.',
        'empty'           => 'El archivo está vacío.',
        'no-columns'      => 'No se encontró ninguna columna conocida en la primera fila. Columnas esperadas: :columns.',
        'missing-columns' => 'Faltan estas columnas obligatorias: :columns.',
        'max-rows'        => 'Solo se leyeron las primeras :max filas. Divida el archivo y suba el resto.',
        'formula'         => 'Fila :row: la celda :column empieza como una fórmula de hoja de cálculo y no se importó.',
        'row'             => 'Fila :row: :reason',
    ],

    'action' => [
        'label'          => 'Importar',
        'heading'        => 'Importar desde una hoja de cálculo',
        'description'    => 'Suba una plantilla DEKA, una exportación de ERPNext o de Odoo (CSV o Excel), de hasta :max filas. Las filas con problemas se omiten y se listan por número.',
        'submit'         => 'Importar',
        'source'         => 'El archivo proviene de',
        'file'           => 'Archivo',
        'file-helper'    => 'Columnas obligatorias: :columns.',
        'download-csv'   => 'Descargar la plantilla (CSV)',
        'download-excel' => 'Descargar la plantilla (Excel)',

        'sources' => [
            'deka'    => 'Plantilla DEKA',
            'erpnext' => 'Exportación de ERPNext',
            'odoo'    => 'Exportación de Odoo',
        ],

        'notifications' => [
            'unreadable'       => 'No se pudo leer el archivo subido.',
            'refused'          => 'No tiene permiso para importar estos registros en esta empresa.',
            'nothing-imported' => 'No se importó nada.',
            'imported'         => ':count registro(s) importado(s).',
            'skipped'          => ':count fila(s) omitida(s):',
            'more-errors'      => '… y :count más.',
        ],
    ],
];
