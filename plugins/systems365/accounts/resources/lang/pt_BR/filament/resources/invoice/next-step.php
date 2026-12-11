<?php

return [
    'status' => [
        'draft'            => 'Rascunho',
        'overdue'          => 'Vencida há :days dia|Vencida há :days dias',
        'partly-overdue'   => 'Paga em parte · vencida há :days dia|Paga em parte · vencida há :days dias',
        'due-today'        => 'Vence hoje',
        'partly-due-today' => 'Paga em parte · vence hoje',
        'due-in'           => 'Vence em :days dia|Vence em :days dias',
        'partly-due-in'    => 'Paga em parte · vence em :days dia|Paga em parte · vence em :days dias',
    ],

    'message' => [
        'draft'   => 'Ainda não enviada. Confirme quando estiver pronta, ou use Imprimir e enviar: o envio também confirma.',
        'overdue' => 'O pagamento está vencido. Envie um lembrete ou registre o pagamento se já chegou.',
        'open'    => 'Envie ao cliente e registre o pagamento quando chegar.',
    ],

    'summary' => [
        'paid-on'    => 'Pago em :date',
        'amount-due' => 'Valor em aberto',
    ],
];
