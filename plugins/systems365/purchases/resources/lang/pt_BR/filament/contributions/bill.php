<?php

return [
    'linked-order' => [
        'label' => 'Pedido de compra',
    ],

    'goods' => [
        'label'    => 'Mercadorias',
        'waiting'  => 'Aguardando recebimento',
        'received' => 'Recebidas',
        'confirm'  => 'Marcar as mercadorias do pedido de compra desta conta como recebidas. O estoque sobe na hora.',
    ],

    'landed-cost' => [
        'label'       => 'Somar ao custo do estoque',
        'heading'     => 'Somar frete, impostos ou desembaraço ao custo do estoque',
        'description' => 'Os encargos escolhidos são divididos entre as mercadorias recebidas nas remessas escolhidas, pelo valor. Mercadorias ainda em estoque custam mais; as já vendidas somam ao custo das vendas.',
        'lines'       => 'Encargos desta conta',
        'orders'      => 'Remessa (pedido de compra)',
        'orders-hint' => 'Cada remessa tem o seu próprio frete, impostos e desembaraço. O pedido desta conta vem selecionado.',
        'submit'      => 'Somar ao custo do estoque',
        'done'        => 'Somado ao custo do estoque.',
        'applied'     => 'Somado ao custo do estoque',
        'entry'       => 'Custo de importação :bill → :orders',
        'reversed'    => 'Custo de importação de :bill estornado',

        'split-for'           => 'Dividir :charge',
        'split-label'         => 'Dividir',
        'description-expense' => 'Este pagamento (impostos, taxas portuárias) é dividido entre as mercadorias recebidas nas remessas escolhidas. Mercadorias ainda em estoque custam mais; as já vendidas somam ao custo das vendas.',

        'split' => [
            'value'    => 'Pelo valor',
            'quantity' => 'Pela quantidade',
            'weight'   => 'Pelo peso',
            'equal'    => 'Em partes iguais',
        ],

        'summary' => [
            'title'          => 'Custo de importação',
            'charge'         => 'Encargo',
            'split'          => 'Divisão',
            'amount'         => 'Valor',
            'total'          => 'Custo de importação total',
            'product'        => 'Produto',
            'quantity'       => 'Recebido',
            'goods-unit'     => 'Mercadoria por unidade',
            'landed-unit'    => 'Importação por unidade',
            'total-unit'     => 'Custo por unidade',
            'shipment-total' => 'Total da remessa',
        ],

        'errors' => [
            'not-available'         => 'Custos de importação exigem uma conta de fornecedor confirmada numa empresa que valoriza o estoque a cada movimento.',
            'not-allowed'           => 'Você não pode alterar esta conta.',
            'no-lines'              => 'Escolha pelo menos um encargo desta conta que ainda não esteja no custo do estoque.',
            'no-orders'             => 'Escolha uma remessa com mercadorias recebidas.',
            'not-available-expense' => 'Custos de importação exigem uma despesa lançada numa empresa que valoriza o estoque a cada movimento.',
            'not-allowed-expense'   => 'Você não pode alterar esta despesa.',
            'no-weight'             => 'As remessas escolhidas não têm peso de produto. Informe o peso nos produtos ou divida de outra forma.',
            'no-goods'              => 'As remessas escolhidas não têm mercadorias recebidas com valor para dividir o custo.',
        ],
    ],
];
