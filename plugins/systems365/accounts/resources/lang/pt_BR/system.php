<?php

return [
    'move' => [
        'no-journal-found-title' => 'A contabilidade não está configurada',
        'no-journal-found'       => 'Nenhum diário foi encontrado na empresa :company para nenhum destes tipos: :types. Configure primeiro um plano de contas para esta empresa.',
    ],

    'tax-formula' => [
        'empty'                => 'A fórmula não pode estar vazia.',
        'invalid-character'    => 'A fórmula contém um caractere inválido: :character',
        'unexpected-token'     => 'A fórmula contém um elemento inesperado: :token',
        'unexpected-end'       => 'A fórmula termina de forma inesperada.',
        'unclosed-parenthesis' => 'A fórmula contém um parêntese não fechado.',
        'unknown-variable'     => 'Variável desconhecida ":variable". Apenas estas variáveis estão disponíveis: :variables',
        'unknown-function'     => 'Função desconhecida ":function". Apenas estas funções estão disponíveis: :functions',
    ],

    'document-edit' => [
        'refused'         => 'Você pode ver este documento, mas não alterá-lo. Peça acesso de edição a um administrador.',
        'not-on-document' => 'Esse lançamento não faz parte deste documento. Atualize a página e tente novamente.',
    ],

    'payment' => [
        'missing-payment-type' => 'Defina o tipo de pagamento antes de confirmar este pagamento.',
    ],
];
