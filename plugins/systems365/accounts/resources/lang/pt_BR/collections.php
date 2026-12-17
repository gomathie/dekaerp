<?php

return [
    'verify' => 'Verificar Mobile Money',
    'errors' => [
        'no-cash-journal'     => 'Esta empresa não tem diário de caixa.',
        'no-momo-journal'     => 'Esta empresa não tem diário Mobile Money.',
        'no-general-journal'  => 'Esta empresa não tem diário geral.',
        'no-receivable'       => 'Esta empresa não tem conta a receber para a falta do motorista.',
        'reference-required'  => 'Informe a referência Mobile Money.',
        'reference-used'      => 'Esta referência Mobile Money já foi verificada nesta empresa.',
        'not-pending'         => 'Somente um pagamento Mobile Money pendente pode ser verificado.',
        'not-allowed'         => 'Você não pode verificar Mobile Money.',
        'other-company'       => 'Esse registro pertence a outra empresa.',
        'invoice-missing'     => 'A fatura deste pagamento está ausente.',
        'payment-not-found'   => 'Não foi possível associar o pagamento a esta cobrança. Nada foi registrado; tente novamente.',
        'pending-not-posted'  => 'Um pagamento Mobile Money pendente não pode ser confirmado até um caixa verificá-lo.',
    ],
];
