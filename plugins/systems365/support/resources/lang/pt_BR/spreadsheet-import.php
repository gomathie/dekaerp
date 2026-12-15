<?php

return [
    'errors' => [
        'unknown-source'  => 'Esta origem de arquivo não é suportada.',
        'empty'           => 'O arquivo está vazio.',
        'no-columns'      => 'Nenhuma coluna conhecida foi encontrada na primeira linha. Colunas esperadas: :columns.',
        'missing-columns' => 'Faltam estas colunas obrigatórias: :columns.',
        'max-rows'        => 'Apenas as primeiras :max linhas foram lidas. Divida o arquivo e envie o restante.',
        'formula'         => 'Linha :row: a célula :column começa como uma fórmula de planilha e não foi importada.',
        'row'             => 'Linha :row: :reason',
    ],

    'action' => [
        'label'          => 'Importar',
        'heading'        => 'Importar de uma planilha',
        'description'    => 'Envie um modelo DEKA, uma exportação do ERPNext ou do Odoo (CSV ou Excel), com até :max linhas. Linhas com problema são ignoradas e listadas pelo número.',
        'submit'         => 'Importar',
        'source'         => 'O arquivo vem de',
        'file'           => 'Arquivo',
        'file-helper'    => 'Colunas obrigatórias: :columns.',
        'download-csv'   => 'Baixar o modelo (CSV)',
        'download-excel' => 'Baixar o modelo (Excel)',

        'sources' => [
            'deka'    => 'Modelo DEKA',
            'erpnext' => 'Exportação do ERPNext',
            'odoo'    => 'Exportação do Odoo',
        ],

        'notifications' => [
            'unreadable'       => 'Não foi possível ler o arquivo enviado.',
            'refused'          => 'Você não tem permissão para importar estes registros nesta empresa.',
            'nothing-imported' => 'Nada foi importado.',
            'imported'         => ':count registro(s) importado(s).',
            'skipped'          => ':count linha(s) ignorada(s):',
            'more-errors'      => '… e mais :count.',
        ],
    ],
];
