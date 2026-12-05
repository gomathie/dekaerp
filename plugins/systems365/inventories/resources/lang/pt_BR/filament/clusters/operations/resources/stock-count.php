<?php

return [
    'navigation' => [
        'title'  => 'Contagens',
        'single' => 'Contagem',
    ],
    'form' => [
        'location'      => 'Armazém ou local',
        'location-help' => 'Tudo o que está aqui e nos locais abaixo é listado.',
        'counter'       => 'Contador',
        'scheduled-at'  => 'Data da contagem',
        'note'          => 'Observação',
    ],
    'infolist' => [
        'name'         => 'Contagem',
        'state'        => 'Situação',
        'kind'         => 'Tipo',
        'kinds'        => [
            'manual' => 'Manual',
            'cycle'  => 'Contagem cíclica',
        ],
        'location'     => 'Armazém ou local',
        'counter'      => 'Contador',
        'scheduled-at' => 'Data da contagem',
        'applied-by'   => 'Aplicado por',
        'applied-at'   => 'Aplicado em',
        'note'         => 'Observação',
    ],
    'table' => [
        'name'         => 'Contagem',
        'location'     => 'Armazém ou local',
        'counter'      => 'Contador',
        'scheduled-at' => 'Data da contagem',
        'lines'        => 'Linhas',
        'state'        => 'Situação',
    ],
    'actions' => [
        'cycle-counts' => [
            'label'       => 'Criar contagens cíclicas',
            'description' => 'Lista os produtos a contar pela classe A, B ou C, uma contagem por armazém. Isso também roda todas as manhãs.',
            'done'        => '{0} Nada a contar no momento.|{1} :count contagem cíclica criada.|[2,*] :count contagens cíclicas criadas.',
        ],
        'frequencies' => [
            'label'       => 'Frequência de contagem',
            'description' => 'Com que frequência cada classe é contada. As classes são calculadas todo mês pelas vendas dos últimos 12 meses: A é 80% do valor, B os 15% seguintes, C o resto.',
            'a'           => 'Classe A a cada',
            'b'           => 'Classe B a cada',
            'c'           => 'Classe C a cada',
            'days'        => 'dias',
            'saved'       => 'Frequência salva.',
        ],
        'start' => [
            'label' => 'Começar a contar',
            'done'  => 'Contagem iniciada.',
        ],
        'print' => [
            'label' => 'Imprimir folha de contagem',
        ],
        'submit' => [
            'label'       => 'Enviar',
            'description' => 'A contagem é fechada e aguarda alguém autorizado a aplicá-la. Linhas em branco não são alteradas.',
            'done'        => 'Contagem enviada.',
        ],
        'apply' => [
            'label'       => 'Aplicar ao estoque',
            'description' => 'Cada linha contada passa a ser o estoque disponível, registrada como ajuste. Movimentações desde o início da contagem são consideradas.',
            'done'        => 'Estoque atualizado pela contagem.',
        ],
        'cancel' => [
            'label' => 'Cancelar contagem',
            'done'  => 'Contagem cancelada.',
        ],
    ],
    'lines' => [
        'title'          => 'Linhas',
        'location'       => 'Local',
        'product'        => 'Produto',
        'lot'            => 'Lote',
        'expected'       => 'Esperado',
        'counted'        => 'Contado',
        'difference'     => 'Diferença',
        'applied'        => 'Aplicado',
        'counted-filter' => 'Contado',
        'add'            => [
            'label' => 'Adicionar linha',
        ],
    ],
    'sheet' => [
        'title'      => 'Folha de contagem',
        'location'   => 'Armazém ou local',
        'counter'    => 'Contador',
        'date'       => 'Data',
        'place'      => 'Local',
        'product'    => 'Produto',
        'lot'        => 'Lote',
        'unit'       => 'Unidade',
        'counted'    => 'Contado',
        'empty'      => 'Nenhum estoque aqui.',
        'counted-by' => 'Contado por (nome e assinatura)',
        'checked-by' => 'Conferido por (nome e assinatura)',
    ],
];
