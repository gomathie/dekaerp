<?php

return [
    'header-actions' => [
        'import' => [
            'label'          => 'Importar números de lote ou série',
            'heading'        => 'Importar números de lote ou série',
            'description'    => 'Escolha uma linha rastreável e cole as linhas ou envie um arquivo CSV/XLS/XLSX de até 2 MiB. Máximo de :max linhas. Os números existentes serão mantidos.',
            'submit'         => 'Importar números',
            'line'           => 'Linha do recebimento',
            'paste'          => 'Colar linhas',
            'paste-help'     => 'Uma linha por número: number, quantity, expiration_date. O cabeçalho é opcional.',
            'file'           => 'Planilha',
            'template-csv'   => 'Baixar modelo CSV',
            'template-excel' => 'Baixar modelo Excel',
            'unreadable'     => 'Não foi possível ler o arquivo enviado.',
            'title'          => 'Números importados',
            'success'        => ':count linhas importadas para :line. Quantidade total numerada: :quantity :unit.',
            'over'           => 'Recebimento acima do previsto: :over :unit além do planejado :planned :unit. O recebimento continua aberto.',
        ],

        'print' => [
            'label' => 'Imprimir',
        ],

        'delete' => [
            'notification' => [
                'success' => [
                    'title' => 'Recebimento excluído',
                    'body'  => 'O recebimento foi excluído com sucesso.',
                ],

                'error' => [
                    'title' => 'Não foi possível excluir o recebimento',
                    'body'  => 'O recebimento não pode ser excluído porque está em uso.',
                ],
            ],
        ],
    ],
];
