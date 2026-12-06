<?php

return [
    'statement-name' => 'Extracto del :from al :to',
    'entry-label'    => 'Línea de extracto bancario',

    'fields' => [
        'date'            => 'fecha',
        'amount'          => 'importe',
        'balance'         => 'saldo',
        'opening-balance' => 'Saldo inicial',
        'closing-balance' => 'Saldo final',
    ],

    'errors' => [
        'not-allowed'            => 'No puede conciliar esta cuenta bancaria.',
        'not-a-bank-journal'     => 'Elija un diario de banco o de caja.',
        'foreign-currency'       => 'Este diario usa una moneda extranjera. Por ahora solo se pueden conciliar cuentas en la moneda de la empresa.',
        'missing-bank-account'   => 'Este diario no tiene cuenta bancaria. Defina primero su cuenta por defecto.',
        'empty-file'             => 'El archivo no tiene líneas de extracto.',
        'too-many-rows'          => 'El archivo tiene más de :max líneas. Divídalo en extractos más pequeños.',
        'bad-row'                => 'Línea :row: no se puede leer el campo :field. Revise los números de columna y el formato de fecha.',
        'already-reconciled'     => 'Esta línea ya está conciliada.',
        'payment-does-not-match' => 'Ese pago no corresponde a esta línea: debe estar en el mismo diario bancario, por el mismo importe y sentido, y no estar ya conciliado.',
        'expense-does-not-match' => 'Ese gasto no corresponde a esta línea: debe estar pagado desde la misma cuenta bancaria, por el mismo importe, a pocos días de la línea, y no estar ya conciliado.',
        'account-not-allowed'    => 'Esa cuenta no se puede usar aquí. Las cuentas de clientes y proveedores se liquidan conciliando un pago.',
        'not-template'           => 'Un archivo Excel debe usar la plantilla de extracto DEKA. Descárguela desde este diálogo, o importe el archivo de su banco en CSV.',
        'template-value'         => 'Línea :row: no se puede leer :field. Escriba los importes con punto y sin símbolo de moneda, por ejemplo 1250.50.',
        'template-date'          => 'Línea :row: escriba la fecha como AAAA-MM-DD, por ejemplo 2026-11-30.',
        'template-required'      => 'Línea :row: Fecha, Descripción y Entrada o Salida son obligatorios.',
        'template-both'          => 'Línea :row: ponga el importe en Money in o en Money out, no en ambos.',
        'template-formula'       => 'Línea :row: :column empieza con un carácter que las hojas de cálculo ejecutan como fórmula. Quítelo e importe de nuevo.',
        'template-currency'      => 'Este extracto está en :file, pero la cuenta bancaria está en :journal. Impórtelo en una cuenta en :file.',
        'template-unbalanced'    => 'El extracto no cuadra: saldo inicial :opening más entradas :in menos salidas :out da :computed, pero el saldo final es :closing (diferencia :difference).',
        'nothing-new'            => 'Todas las líneas de este archivo ya están importadas: sus referencias ya están en esta cuenta bancaria.',
    ],
];
