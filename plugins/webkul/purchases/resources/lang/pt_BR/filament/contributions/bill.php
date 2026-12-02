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

        'errors' => [
            'not-available' => 'Custos de importação exigem uma conta de fornecedor confirmada numa empresa que valoriza o estoque a cada movimento.',
            'not-allowed'   => 'Você não pode alterar esta conta.',
            'no-lines'      => 'Escolha pelo menos um encargo desta conta que ainda não esteja no custo do estoque.',
            'no-orders'     => 'Escolha uma remessa com mercadorias recebidas.',
            'no-goods'      => 'As remessas escolhidas não têm mercadorias recebidas com valor para dividir o custo.',
        ],
    ],
];
