<?php

return [
    'label'       => 'Registrar um custo',
    'heading'     => 'Registrar um custo',
    'description' => 'Duas perguntas e o formulário certo se abre. O que importa é quando você paga, não quem forneceu.',
    'submit'      => 'Abrir o formulário',

    'kind' => [
        'label'   => 'O que é?',
        'stock'   => 'Mercadorias para o estoque',
        'service' => 'Um serviço ou custo do dia a dia',
        'hint'    => 'Mercadorias que você vende ou guarda no depósito vão numa fatura, para entrar no estoque. Luz, aluguel, combustível, consertos e crédito de celular são custos do dia a dia.',
    ],

    'paid' => [
        'label' => 'Você já pagou?',
        'yes'   => 'Sim, já pago',
        'no'    => 'Não, pagamos depois',
        'hint'  => 'Pago: uma despesa, lançada na hora. Não pago: uma conta, que aparece como devida até você pagar.',
    ],
];
