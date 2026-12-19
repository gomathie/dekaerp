<?php

return [
    'move' => [
        'no-journal-found-title' => 'La contabilidad no está configurada',
        'no-journal-found'       => 'No se encontró ningún diario en la empresa :company para ninguno de estos tipos: :types. Configure primero un plan de cuentas para esta empresa.',
    ],

    'tax-formula' => [
        'empty'                => 'La fórmula no puede estar vacía.',
        'invalid-character'    => 'La fórmula contiene un carácter no válido: :character',
        'unexpected-token'     => 'La fórmula contiene un elemento inesperado: :token',
        'unexpected-end'       => 'La fórmula termina de forma inesperada.',
        'unclosed-parenthesis' => 'La fórmula contiene un paréntesis sin cerrar.',
        'unknown-variable'     => 'Variable desconocida ":variable". Solo están disponibles estas variables: :variables',
        'unknown-function'     => 'Función desconocida ":function". Solo están disponibles estas funciones: :functions',
    ],

    'document-edit' => [
        'refused'         => 'Puede ver este documento, pero no modificarlo. Pida acceso de edición a un administrador.',
        'not-on-document' => 'Ese apunte no forma parte de este documento. Actualice la página e inténtelo de nuevo.',
    ],

    'payment' => [
        'missing-payment-type' => 'Indique el tipo de pago antes de confirmar este pago.',
    ],
];
