<?php

return [
    'base-currency' => [
        'title'       => 'Moeda base',
        'description' => 'Alterar a moeda contábil de uma empresa que já tem lançamentos. Somente Super Admin; fica registrado no log de atividades.',
        'action'      => 'Alterar moeda base',
        'warning'     => 'Esta empresa tem :count lançamentos publicados. Eles mantêm sua moeda e taxa, mas os relatórios passarão a usar a nova moeda base. A alteração, seu nome e seu motivo são registrados.',
        'changed'     => 'Moeda base alterada',
        'fields'      => [
            'currency'           => 'Nova moeda base',
            'reason'             => 'Motivo',
            'move-journals'      => 'Mover também os diários de caixa e banco vazios',
            'move-journals-help' => 'Diários de caixa e banco na moeda antiga sem lançamentos passam para a nova. Os que têm lançamentos mantêm a moeda.',
        ],
    ],

    'sale-currency' => [
        'title'       => 'Pergunta de moeda nas novas faturas',
        'description' => 'Para empresas que vendem em mais de uma moeda.',
        'field'       => 'Perguntar a moeda de cada venda',
        'helper'      => 'Uma nova fatura, cotação ou pedido de venda pergunta primeiro a moeda e, se for estrangeira, pede a confirmação da taxa do dia. Só é perguntado se a empresa tiver mais de uma moeda.',
    ],

    'goods-cost' => [
        'title'       => 'Conta de custo das mercadorias vendidas',
        'description' => 'Para empresas que compram mercadorias para revender.',
        'field'       => 'Conta padrão de custo das mercadorias vendidas',
        'helper'      => 'Usada para mercadorias compradas em uma fatura quando nem o produto nem sua categoria têm conta. Deixe vazio para usar a primeira conta de custo das mercadorias vendidas do plano.',
    ],

    'accounting-setup' => [
        'title'        => 'A contabilidade não está configurada',
        'description'  => 'Esta empresa ainda não tem plano de contas nem diários de vendas e compras, por isso não pode faturar nem receber.',
        'action'       => 'Configurar a contabilidade',
        'done'         => 'A contabilidade está configurada. A empresa já pode faturar.',
        'not-possible' => 'Não foi possível configurar a contabilidade: não há empresa de onde copiar o plano de contas.',
        'refused'      => 'Você não pode configurar a contabilidade desta empresa.',
    ],

    'write-off' => [
        'title'       => 'Conta de baixas',
        'description' => 'Onde «Baixar» registra um saldo não pago de uma fatura de cliente.',
        'field'       => 'Conta de baixas',
        'helper'      => 'Normalmente uma conta de despesa com créditos incobráveis. Todas as baixas desta empresa vão para ela; não se altera na janela de baixa. Deixe vazio para desativar «Baixar».',
    ],
];
