<?php

return [
    'navigation' => [
        'title' => 'Visão geral',
    ],

    'title' => 'Visão geral',

    'groups' => [
        'sales-purchases' => 'Vendas e compras',
        'operations'      => 'Operações',
        'accounting'      => 'Contabilidade',
    ],

    'sections' => [
        'sales'     => 'Vendas',
        'purchases' => 'Compras',
        'invoices'  => 'Faturas e contas',
    ],

    'filters' => [
        'sections'       => 'Mostrar',
        'all-sections'   => 'Todas as seções',
        'date-range'     => 'Período',
        'product'        => 'Produto',
        'all-products'   => 'Todos os produtos',
        'category'       => 'Categoria',
        'all-categories' => 'Todas as categorias',
    ],

    'headline' => [
        'heading'         => 'Visão rápida',
        'sales'           => 'Vendas',
        'purchases'       => 'Compras',
        'invoices'        => 'Faturas',
        'revenue'         => 'Receita',
        'orders'          => '{0} Nenhuma venda|{1} 1 venda|[2,*] :count vendas',
        'purchase-orders' => '{0} Nenhum pedido|{1} 1 pedido|[2,*] :count pedidos',
        'open-quotations' => 'Cotações abertas',
        'spend'           => 'Gasto em compras',
        'open-rfqs'       => 'Solicitações abertas',
        'to-receive'      => 'A receber',
        'to-receive-hint' => 'Pedidos confirmados ainda não recebidos por completo',
        'empty-period'    => 'Nada neste período. O mais recente é de :date; escolha um período maior acima.',
        'to-collect'      => 'A receber',
        'to-pay'          => 'A pagar',
        'overdue'         => '{0} Nenhuma vencida|{1} 1 vencida|[2,*] :count vencidas',
    ],

    'attention' => [
        'heading'               => 'Precisa de atenção',
        'empty'                 => 'Tudo em dia. Nada está esperando por você.',
        'overdue-invoices'      => '{1} 1 fatura vencida|[2,*] :count faturas vencidas',
        'overdue-bills'         => '{1} 1 conta vencida|[2,*] :count contas vencidas',
        'bills-due-soon'        => '{1} 1 conta vence esta semana|[2,*] :count contas vencem esta semana',
        'missing-logo'          => 'Adicione o logotipo da sua empresa para imprimi-lo em faturas e pedidos',
        'old-quotations'        => '{1} 1 cotação aguardando há mais de 7 dias|[2,*] :count cotações aguardando há mais de 7 dias',
        'rfqs-to-approve'       => '{1} 1 compra para aprovar|[2,*] :count compras para aprovar',
        'draft-invoices'        => '{1} 1 fatura em rascunho para confirmar|[2,*] :count faturas em rascunho para confirmar',
        'draft-invoices-amount' => '{1} 1 fatura em rascunho para confirmar (:amount)|[2,*] :count faturas em rascunho para confirmar (:amount)',
    ],

    'actions' => [
        'new-invoice'   => 'Nova fatura',
        'new-bill'      => 'Nova conta',
        'new-quotation' => 'Nova cotação',
        'new-rfq'       => 'Nova solicitação de cotação',
    ],

    'cash' => [
        'heading'     => 'Entradas e saídas de dinheiro',
        'in'          => 'Entradas',
        'out'         => 'Saídas',
    ],

    'trend' => ':change em relação ao período anterior',

    'modules' => [
        'heading' => 'Em toda a empresa',
        'open'    => 'Abrir',
    ],

    'more' => [
        'show' => 'Ver todos os gráficos e listas (:count)',
        'hide' => 'Ver menos',
    ],

    'board' => [
        'updated'       => 'Atualizado às :time',
        'figures'       => 'Números principais',
        'charts' => [
            'heading'   => 'Seis meses',
            'sales'     => 'Vendas ao longo do tempo',
            'purchases' => 'Compras ao longo do tempo',
            'total'     => ':amount nos últimos 6 meses',
        ],
        'orders'        => 'Vendas',
        'conversion'    => 'Cotação → pedido',
        'by-supplier'   => 'Gastos por fornecedor',
        'other'         => 'Outros',
        'expenses'      => 'Despesas',
        'expenses-paid' => 'Pago',
        'top-expenses'  => 'Principais despesas',
        'paid'          => 'Pagas',
        'open'          => 'Em aberto',
        'overdue'       => 'Vencidas',
        'show'          => 'Mostrar',
        'tab-overdue'   => 'Vencidas',
        'tab-soon'      => 'Vencem esta semana',
        'tab-open'      => 'Todas em aberto',
        'nothing'       => 'Nada aqui.',
        'customer'      => 'Cliente',
        'due'           => 'Vencimento',
        'no-due-date'   => 'Sem vencimento',
        'due-today'     => 'Vence hoje',
        'due-on'        => 'Vence em :date',
        'days-late'     => '{1} 1 dia de atraso|[2,*] :count dias de atraso',
    ],
];
