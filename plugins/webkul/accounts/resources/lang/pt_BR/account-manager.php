<?php

return [
    'post-action-validate' => [
        'customer-required'    => 'Informe um Cliente válido para prosseguir com a validação da Fatura de cliente.',
        'vendor-required'      => 'Informe um Fornecedor válido para prosseguir com a validação da Fatura de fornecedor.',
        'bank-archived'        => 'A Conta bancária do parceiro selecionada vinculada a esta fatura está arquivada.',
        'negative-amount'      => 'A fatura não pode ser confirmada com valor total negativo.',
        'date-required'        => 'Informe uma Data da fatura/reembolso válida para prosseguir com a validação da fatura/reembolso.',
        'currency-archived'    => 'Você não pode confirmar uma fatura com uma moeda arquivada.',
        'account-deprecated'   => 'Uma ou mais linhas desta fatura usam contas obsoletas.',
        'lines-required'       => 'Adicione pelo menos uma linha à fatura.',
        'draft-state-required' => 'Somente faturas em rascunho podem ser confirmadas.',
        'journal-archived'     => 'Você não pode confirmar uma fatura com um diário arquivado.',
        'unbalanced'           => 'Este lançamento contábil está desbalanceado e não pode ser lançado. O total de débito deve ser igual ao total de crédito.',
        'rate-missing'         => 'Esta fatura não tem taxa de câmbio para :currency, então o valor na moeda da empresa ficaria errado. Adicione uma taxa para :currency e confirme novamente.',
    ],

    'change-reason' => [
        'required'            => 'Informe o motivo para alterar um documento confirmado.',
        'field'               => 'Motivo da alteração',
        'helper'              => 'Fica no histórico do documento, por exemplo "O cliente pediu 10% de desconto".',
        'reset'               => 'Voltou para rascunho. Motivo: :reason',
        'cancelled'           => 'Cancelado. Motivo: :reason',
        'api'                 => 'Alterado pela API',
        'cancel-has-payments' => 'Este documento tem um pagamento ou crédito aplicado, por isso não pode ser cancelado. Remova primeiro o pagamento ou crédito e depois cancele-o.',
    ],

    'lock-date' => [
        'locked'        => 'Lançamentos com data em ou antes de :date estão bloqueados. Peça ao seu administrador para mover a data de bloqueio primeiro.',
        'not-allowed'   => 'Somente um administrador da empresa ou um contador com a permissão de desbloqueio pode alterar a data de bloqueio.',
        'future'        => 'A data de bloqueio não pode estar no futuro.',
        'action'        => 'Data de bloqueio',
        'field'         => 'Bloquear lançamentos até',
        'helper'        => 'Lançamentos registrados com esta data ou anterior não podem ser alterados. Deixe vazio para desbloquear todos os períodos.',
        'current'       => 'Bloqueado atualmente até :date.',
        'none'          => 'Nenhum período está bloqueado.',
        'saved'         => 'Data de bloqueio salva',
    ],

    'documents' => [
        'titles' => [
            'invoice'     => 'Fatura nº :name',
            'bill'        => 'Fatura de fornecedor nº :name',
            'refund'      => 'Reembolso nº :name',
            'credit-note' => 'Nota de crédito nº :name',
        ],

        'labels' => [
            'invoice-date'          => 'Data da fatura',
            'bill-date'             => 'Data',
            'refund-date'           => 'Data do reembolso',
            'credit-note-date'      => 'Data da nota de crédito',
            'source'                => 'Origem',
            'due-date'              => 'Data de vencimento',
            'product'               => 'Produto',
            'quantity'              => 'Quantidade',
            'unit'                  => 'Unidade',
            'unit-price'            => 'Preço unitário',
            'subtotal'              => 'Subtotal',
            'tax'                   => 'Imposto',
            'discount'              => 'Desconto',
            'grand-total'           => 'Total geral',
            'payment-information'   => 'Informações de pagamento',
            'payment-communication' => 'Comunicação de pagamento',
            'account-details'       => 'nestes dados bancários:',
        ],
    ],
];
