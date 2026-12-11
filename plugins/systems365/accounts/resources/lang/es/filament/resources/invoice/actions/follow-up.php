<?php

return [
    'menu'                 => 'Recordatorios',
    'stop'                 => 'Detener recordatorios',
    'resume'               => 'Reanudar recordatorios',
    'stopped'              => 'Los recordatorios automáticos están detenidos para esta factura.',
    'resumed'              => 'Los recordatorios automáticos vuelven a estar activos para esta factura.',
    'expected'             => 'Fecha de pago prevista',
    'expected-description' => 'Cuándo dijo el cliente que pagaría. Se muestra en la factura; deje la fecha vacía para quitarla.',
    'saved'                => 'Fecha de pago prevista guardada.',
    'refused'              => 'No puede cambiar los recordatorios de esta factura.',
    'note-too-long'        => 'La nota puede tener como máximo :max caracteres.',
    'date-before-invoice'  => 'La fecha de pago prevista no puede ser anterior a la fecha de la factura.',
    'expected-on'          => 'El cliente prevé pagar el :date.',
    'stopped-badge'        => 'Recordatorios detenidos',

    'fields' => [
        'date' => 'Fecha',
        'note' => 'Nota',
    ],

    'history' => [
        'stopped'          => 'Recordatorios automáticos detenidos por :name.',
        'resumed'          => 'Recordatorios automáticos reanudados por :name.',
        'expected-set'     => 'Fecha de pago prevista fijada en :date por :name.',
        'expected-cleared' => 'Fecha de pago prevista quitada por :name.',
    ],
];
