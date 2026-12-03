<?php

return [
    'title' => 'Registrar pagamento',

    'paid-now' => [
        'label'       => 'Paga agora',
        'helper'      => 'Ao salvar, a fatura é confirmada e o pagamento total é registrado.',
        'invalid'     => 'Esta forma de pagamento não pode ser usada para esta fatura.',
        'not-allowed' => 'Você não tem permissão para registrar pagamentos.',
    ],

    'form' => [
        'more-options' => 'Mais opções',
        'hints'        => [
            'balance-after'  => 'Saldo após este pagamento: :amount',
            'kept-as-credit' => ':amount ficará como crédito deste cliente',
        ],
        'fields'       => [
            'paid-how'               => 'Como foi pago?',
            'new-way'                => 'Nova forma de pagamento (ex.: Wave, cartão)',
            'journal'                => 'Diário',
            'amount'                 => 'Valor',
            'currency'               => 'Moeda',
            'payment-method-line'    => 'Linha do método de pagamento',
            'payment-date'           => 'Data do pagamento',
            'recipient-bank-account' => 'Conta bancária do destinatário',
            'communication'          => 'Referência',
            'communication-help'     => 'Número da transação, do cheque ou do Mobile Money. Começa com o número da fatura.',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title'      => 'Falha no pagamento',
            'plain-body' => 'Não foi possível preparar este pagamento. Nossa equipe foi avisada. Tente novamente em instantes ou fale com o suporte.',
        ],
    ],

    'bank-charges' => [
        'label'   => 'Tarifas bancárias',
        'helper'  => 'O que o banco reteve. O valor acima é o que o cliente pagou; a fatura fica quitada e as tarifas são lançadas como despesa.',
        'account' => 'Conta de tarifas bancárias',
        'line'    => 'Tarifas bancárias',

        'errors' => [
            'received-only' => 'Tarifas bancárias valem para recebimentos de clientes.',
            'full-only'     => 'Tarifas bancárias exigem um pagamento que quite a fatura (:due). Registre um pagamento parcial sem tarifas.',
            'too-large'     => 'As tarifas devem ser menores que o valor pago.',
            'account'       => 'Escolha uma conta de despesa da empresa para as tarifas bancárias.',
        ],
    ],
];
