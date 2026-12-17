<?php

return [
    'verify' => 'Verificar Mobile Money',
    'errors' => [
        'no-cash-journal'     => 'Esta empresa no tiene diario de caja.',
        'no-momo-journal'     => 'Esta empresa no tiene diario de Mobile Money.',
        'no-general-journal'  => 'Esta empresa no tiene diario general.',
        'no-receivable'       => 'Esta empresa no tiene cuenta por cobrar para el faltante del conductor.',
        'reference-required'  => 'Indique la referencia de Mobile Money.',
        'reference-used'      => 'Esta referencia de Mobile Money ya está verificada en esta empresa.',
        'not-pending'         => 'Solo se puede verificar un pago de Mobile Money pendiente.',
        'not-allowed'         => 'No puede verificar Mobile Money.',
        'other-company'       => 'Ese registro pertenece a otra empresa.',
        'invoice-missing'     => 'Falta la factura de este pago.',
        'payment-not-found'   => 'No se pudo asociar el pago a este cobro. No se registró nada; inténtelo de nuevo.',
        'pending-not-posted'  => 'Un pago de Mobile Money pendiente no se puede confirmar hasta que un cajero lo verifique.',
    ],
];
