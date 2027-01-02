<?php

return [
    'base-currency' => [
        'title'       => 'Moneda base',
        'description' => 'Cambiar la moneda contable de una empresa que ya tiene asientos. Solo Super Admin; queda registrado en el registro de actividad.',
        'action'      => 'Cambiar moneda base',
        'warning'     => 'Esta empresa tiene :count asientos publicados. Conservan su moneda y su tipo de cambio, pero los informes usarán a partir de ahora la nueva moneda base. Se registran el cambio, su nombre y su motivo.',
        'changed'     => 'Moneda base cambiada',
        'fields'      => [
            'currency'           => 'Nueva moneda base',
            'reason'             => 'Motivo',
            'move-journals'      => 'Mover también los diarios de caja y banco vacíos',
            'move-journals-help' => 'Los diarios de caja y banco en la moneda anterior sin asientos pasan a la nueva. Los que tienen asientos conservan su moneda.',
        ],
    ],

    'sale-currency' => [
        'title'       => 'Pregunta de moneda en las facturas nuevas',
        'description' => 'Para empresas que venden en más de una moneda.',
        'field'       => 'Preguntar la moneda de cada venta',
        'helper'      => 'Una factura, un presupuesto o un pedido nuevo pregunta primero la moneda y, si es extranjera, hace confirmar el tipo del día. Solo se pregunta si la empresa tiene más de una moneda.',
    ],

    'goods-cost' => [
        'title'       => 'Cuenta de coste de los bienes vendidos',
        'description' => 'Para empresas que compran bienes para revender.',
        'field'       => 'Cuenta predeterminada de coste de los bienes vendidos',
        'helper'      => 'Se usa para los bienes comprados en una factura cuando ni el producto ni su categoría tienen cuenta. Déjelo vacío para usar la primera cuenta de coste de los bienes vendidos del plan.',
    ],

    'accounting-setup' => [
        'title'        => 'La contabilidad no está configurada',
        'description'  => 'Esta empresa aún no tiene plan de cuentas ni diarios de ventas y compras, así que no puede facturar ni cobrar.',
        'action'       => 'Configurar la contabilidad',
        'done'         => 'La contabilidad está configurada. La empresa ya puede facturar.',
        'not-possible' => 'No se pudo configurar la contabilidad: no hay ninguna empresa de la que copiar el plan de cuentas.',
        'refused'      => 'No puede configurar la contabilidad de esta empresa.',
    ],

    'write-off' => [
        'title'       => 'Cuenta de bajas',
        'description' => 'Dónde «Dar de baja» registra un saldo impagado de una factura de cliente.',
        'field'       => 'Cuenta de bajas',
        'helper'      => 'Normalmente una cuenta de gastos por créditos incobrables. Todas las bajas de esta empresa van a ella; no se cambia en el cuadro de diálogo. Déjelo vacío para desactivar «Dar de baja».',
    ],
];
