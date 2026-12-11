<?php

return [
    'label'           => 'Dar de baja',
    'heading'         => 'Dar de baja el saldo',
    'description'     => 'El saldo de :amount se cierra contra :account y la factura queda pagada. No se puede hacer para una parte del saldo.',
    'done'            => 'Saldo dado de baja.',
    'reason-required' => 'Indique un motivo. Se guarda en el historial de la factura.',
    'reason-too-long' => 'El motivo puede tener como máximo :max caracteres.',
    'refused'         => 'No puede dar de baja esta factura. Solo un administrador de la empresa puede, y solo para una factura contabilizada con saldo pendiente.',
    'no-account'      => 'Elija primero la cuenta de bajas de esta empresa en la ficha de la empresa (Cuenta de bajas).',
    'no-journal'      => 'Esta empresa no tiene un diario general para registrar la baja. Añada uno en la configuración contable.',
    'nothing-due'     => 'No queda nada por dar de baja en esta factura.',
    'not-settled'     => 'La baja no saldó la factura, así que no se registró nada.',
    'entry-label'     => 'Baja de :number',
    'history'         => ':name dio de baja :amount. Motivo: :reason',

    'fields' => [
        'date'   => 'Fecha',
        'reason' => 'Motivo',
    ],
];
