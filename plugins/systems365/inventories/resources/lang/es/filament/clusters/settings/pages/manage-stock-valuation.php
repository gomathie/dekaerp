<?php

return [
    'title'             => 'Valoración de inventario',
    'no-company'        => 'Ninguna empresa seleccionada',
    'method'            => 'Método',
    'periodic'          => 'Periódico: las compras son costo al registrar la factura',
    'perpetual'         => 'Perpetuo: el valor del inventario sigue a la mercancía',
    'since'             => 'Desde :date',
    'movements'         => 'Movimientos valorados',
    'value'             => 'Valor del inventario',
    'explain-periodic'  => 'Las compras cuentan como costo al registrar la factura. La utilidad solo es correcta en los meses en que el inventario se mantiene estable.',
    'explain-perpetual' => 'Cada recepción, entrega, conteo y desecho registra su valor y un asiento en el diario de valoración de inventario. Las entregas registran el costo de ventas: registre una entrega por cada venta de mercancía.',
    'switch'            => [
        'label'             => 'Pasar a perpetuo',
        'description'       => 'Registra el valor del inventario actual, al costo de cada producto, contra la cuenta de apertura, y valora cada movimiento desde ahora. No se puede deshacer desde esta página.',
        'valuation'         => 'Cuenta de valoración de inventario',
        'input'             => 'Cuenta transitoria de inventario (recibido)',
        'cost'              => 'Cuenta de costo de ventas',
        'opening'           => 'Cuenta de saldo de apertura',
        'opening-help'      => 'Normalmente la cuenta de patrimonio de saldos de apertura; el inventario actual ya se contó como costo en meses anteriores.',
        'opening-date'      => 'Fecha del asiento de apertura',
        'opening-date-help' => 'Hoy para empezar de cero. Para corregir una compra registrada como gasto, use la fecha de esa factura y elija su cuenta de gasto arriba.',
        'no-company'        => 'Elija primero una empresa: el cambio se aplica a la empresa activa.',
        'done'              => 'Hecho. :count productos valorados en la apertura.',
        'refused'           => 'Solo un Super Admin activo puede cambiar la valoración de inventario.',
    ],
];
