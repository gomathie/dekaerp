<?php

return [
    'title'             => 'Valoração de estoque',
    'no-company'        => 'Nenhuma empresa selecionada',
    'method'            => 'Método',
    'periodic'          => 'Periódico: compras são custo ao lançar a fatura',
    'perpetual'         => 'Perpétuo: o valor do estoque acompanha as mercadorias',
    'since'             => 'Desde :date',
    'movements'         => 'Movimentações valoradas',
    'value'             => 'Valor do estoque',
    'explain-periodic'  => 'As compras contam como custo ao lançar a fatura. O lucro só fica certo nos meses em que o estoque fica estável.',
    'explain-perpetual' => 'Cada recebimento, entrega, contagem e descarte registra seu valor e um lançamento no diário de valoração de estoque. As entregas lançam o custo das vendas: registre uma entrega para cada venda de mercadorias.',
    'switch'            => [
        'label'             => 'Mudar para perpétuo',
        'description'       => 'Registra o valor do estoque atual, pelo custo de cada produto, contra a conta de abertura, e valora cada movimentação a partir de agora. Não pode ser desfeito nesta página.',
        'valuation'         => 'Conta de valoração de estoque',
        'input'             => 'Conta transitória de estoque (recebido)',
        'cost'              => 'Conta de custo das mercadorias vendidas',
        'opening'           => 'Conta de saldo de abertura',
        'opening-help'      => 'Normalmente a conta de patrimônio dos saldos de abertura; o estoque atual já foi contado como custo em meses anteriores.',
        'opening-date'      => 'Data do lançamento de abertura',
        'opening-date-help' => 'Hoje para começar do zero. Para corrigir uma compra lançada como despesa, use a data dessa fatura e escolha a conta de despesa acima.',
        'no-company'        => 'Escolha primeiro uma empresa: a mudança vale para a empresa ativa.',
        'done'              => 'Pronto. :count produtos valorados na abertura.',
        'refused'           => 'Somente um Super Admin ativo pode mudar a valoração de estoque.',
    ],
];
