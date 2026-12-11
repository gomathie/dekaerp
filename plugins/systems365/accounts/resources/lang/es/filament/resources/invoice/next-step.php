<?php

return [
    'status' => [
        'draft'            => 'Borrador',
        'overdue'          => 'Vencida hace :days día|Vencida hace :days días',
        'partly-overdue'   => 'Pagada en parte · vencida hace :days día|Pagada en parte · vencida hace :days días',
        'due-today'        => 'Vence hoy',
        'partly-due-today' => 'Pagada en parte · vence hoy',
        'due-in'           => 'Vence en :days día|Vence en :days días',
        'partly-due-in'    => 'Pagada en parte · vence en :days día|Pagada en parte · vence en :days días',
    ],

    'message' => [
        'draft'   => 'Aún no enviada. Confírmela cuando esté lista, o use Imprimir y enviar: al enviarla también se confirma.',
        'overdue' => 'El pago está vencido. Envíe un recordatorio o registre el pago si ya llegó.',
        'open'    => 'Envíela al cliente y registre el pago cuando llegue.',
    ],

    'summary' => [
        'paid-on'    => 'Pagado el :date',
        'amount-due' => 'Importe pendiente',
    ],
];
