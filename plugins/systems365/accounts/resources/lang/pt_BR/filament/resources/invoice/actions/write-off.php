<?php

return [
    'label'           => 'Baixar',
    'heading'         => 'Baixar o saldo',
    'description'     => 'O saldo de :amount é encerrado em :account e a fatura fica paga. Não é possível para apenas parte do saldo.',
    'done'            => 'Saldo baixado.',
    'reason-required' => 'Informe um motivo. Ele fica no histórico da fatura.',
    'reason-too-long' => 'O motivo pode ter no máximo :max caracteres.',
    'refused'         => 'Você não pode baixar esta fatura. Somente um administrador da empresa pode, e apenas para uma fatura lançada com saldo em aberto.',
    'no-account'      => 'Escolha primeiro a conta de baixas desta empresa na página da empresa (Conta de baixas).',
    'no-journal'      => 'Esta empresa não tem um diário geral para registrar a baixa. Adicione um na configuração contábil.',
    'nothing-due'     => 'Não resta nada a baixar nesta fatura.',
    'not-settled'     => 'A baixa não quitou a fatura, então nada foi registrado.',
    'entry-label'     => 'Baixa de :number',
    'history'         => ':name baixou :amount. Motivo: :reason',

    'fields' => [
        'date'   => 'Data',
        'reason' => 'Motivo',
    ],
];
