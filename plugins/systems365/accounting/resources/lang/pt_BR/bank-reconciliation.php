<?php

return [
    'statement-name' => 'Extrato de :from a :to',
    'entry-label'    => 'Linha de extrato bancário',

    'fields' => [
        'date'            => 'data',
        'amount'          => 'valor',
        'balance'         => 'saldo',
        'opening-balance' => 'Saldo inicial',
        'closing-balance' => 'Saldo final',
    ],

    'errors' => [
        'not-allowed'            => 'Você não pode conciliar esta conta bancária.',
        'not-a-bank-journal'     => 'Escolha um diário de banco ou de caixa.',
        'foreign-currency'       => 'Este diário usa uma moeda estrangeira. Por enquanto só contas na moeda da empresa podem ser conciliadas.',
        'missing-bank-account'   => 'Este diário não tem conta bancária. Defina primeiro a conta padrão.',
        'empty-file'             => 'O arquivo não tem linhas de extrato.',
        'too-many-rows'          => 'O arquivo tem mais de :max linhas. Divida-o em extratos menores.',
        'bad-row'                => 'Linha :row: não foi possível ler o campo :field. Verifique os números das colunas e o formato da data.',
        'already-reconciled'     => 'Esta linha já está conciliada.',
        'payment-does-not-match' => 'Esse pagamento não corresponde a esta linha: deve estar no mesmo diário bancário, com o mesmo valor e sentido, e ainda não conciliado.',
        'expense-does-not-match' => 'Essa despesa não corresponde a esta linha: deve ter sido paga com a mesma conta bancária, com o mesmo valor, a poucos dias da linha, e ainda não conciliada.',
        'account-not-allowed'    => 'Essa conta não pode ser usada aqui. Contas de clientes e fornecedores são liquidadas conciliando um pagamento.',
        'not-template'           => 'Um arquivo Excel deve usar o modelo de extrato DEKA. Baixe-o nesta janela, ou importe o arquivo do seu banco em CSV.',
        'template-value'         => 'Linha :row: não foi possível ler :field. Escreva os valores com ponto e sem símbolo de moeda, por exemplo 1250.50.',
        'template-date'          => 'Linha :row: escreva a data como AAAA-MM-DD, por exemplo 2026-11-30.',
        'template-required'      => 'Linha :row: Data, Descrição e Entrada ou Saída são obrigatórios.',
        'template-both'          => 'Linha :row: coloque o valor em Money in ou em Money out, não nos dois.',
        'template-formula'       => 'Linha :row: :column começa com um caractere que as planilhas executam como fórmula. Remova-o e importe de novo.',
        'template-currency'      => 'Este extrato está em :file, mas a conta bancária está em :journal. Importe-o em uma conta em :file.',
        'template-unbalanced'    => 'O extrato não fecha: saldo inicial :opening mais entradas :in menos saídas :out dá :computed, mas o saldo final é :closing (diferença :difference).',
        'nothing-new'            => 'Todas as linhas deste arquivo já foram importadas: as referências já estão nesta conta bancária.',
    ],
];
