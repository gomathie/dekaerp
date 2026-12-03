<?php

return [
    'title' => 'Registrar pago',

    'paid-now' => [
        'label'       => 'Pagada ahora',
        'helper'      => 'Al guardar se confirma la factura y se registra el pago completo.',
        'invalid'     => 'Esta forma de pago no se puede usar para esta factura.',
        'not-allowed' => 'No tiene permiso para registrar pagos.',
    ],

    'form' => [
        'more-options' => 'Más opciones',
        'hints'        => [
            'balance-after'  => 'Saldo después de este pago: :amount',
            'kept-as-credit' => ':amount se guardará como crédito de este cliente',
        ],
        'fields'       => [
            'paid-how'               => '¿Cómo se pagó?',
            'new-way'                => 'Nueva forma de pago (p. ej. Wave, tarjeta)',
            'journal'                => 'Diario',
            'amount'                 => 'Importe',
            'currency'               => 'Moneda',
            'payment-method-line'    => 'Línea de método de pago',
            'payment-date'           => 'Fecha de pago',
            'recipient-bank-account' => 'Cuenta bancaria del destinatario',
            'communication'          => 'Referencia',
            'communication-help'     => 'Número de transacción, de cheque o de Mobile Money. Empieza con el número de la factura.',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title'      => 'Pago fallido',
            'plain-body' => 'No se pudo preparar este pago. Nuestro equipo ha sido avisado. Inténtelo de nuevo en un momento o contacte con soporte.',
        ],
    ],

    'bank-charges' => [
        'label'   => 'Comisiones bancarias',
        'helper'  => 'Lo que retuvo el banco. El importe de arriba es lo que pagó el cliente; la factura queda saldada y las comisiones se registran como gasto.',
        'account' => 'Cuenta de comisiones bancarias',
        'line'    => 'Comisiones bancarias',

        'errors' => [
            'received-only' => 'Las comisiones bancarias aplican a cobros de clientes.',
            'full-only'     => 'Las comisiones bancarias requieren un pago que salde la factura (:due). Registre un pago parcial sin comisiones.',
            'too-large'     => 'Las comisiones deben ser menores que el importe pagado.',
            'account'       => 'Elija una cuenta de gastos de la empresa para las comisiones bancarias.',
        ],
    ],
];
