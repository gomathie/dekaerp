<?php

return [
    'create-sale-order' => [
        'label'    => 'Crear pedido de venta',
        'helper'   => 'Al confirmar la factura se crea a partir de ella un pedido de venta confirmado, con entrega para los productos almacenables, para que aparezca en Ventas e Inventario.',
        'required' => 'Obligatorio: esta empresa registra el valor del inventario en cada movimiento, así que una venta de productos almacenables siempre crea su pedido y su entrega.',
    ],

    'linked-order' => [
        'label' => 'Pedido de venta',
    ],
    'goods-delivered-now' => [
        'label'  => 'El cliente se ha llevado la mercancía',
        'helper' => 'Registra la entrega como hecha al confirmar la factura. Desmarque para dejarla al almacén.',
    ],

    'delivery' => [
        'label'               => 'Entrega',
        'waiting'             => 'Pendiente del almacén',
        'done'                => 'Entregada',
        'mark-delivered'      => 'Entregar',
        'confirm-heading'     => '¿Registrar la entrega?',
        'confirm-description' => 'Los artículos de esta factura se registrarán como entregados y saldrán del stock. Los artículos sin stock suficiente quedan pendientes.',
        'delivered'           => 'Entrega registrada.',
        'not-enough-stock'    => 'Algunos artículos no tienen stock; siguen pendientes en Inventario.',
    ],

    'delete' => [
        'question'  => '{1} ¿Cancelar también el pedido de venta :orders y su entrega?|[2,*] ¿Cancelar también los pedidos de venta :orders y sus entregas?',
        'yes'       => 'Sí, cancelar',
        'no'        => 'No, mantener para facturar más tarde',
        'stays'     => '{1} El pedido de venta :orders se mantiene y vuelve a «A facturar».|[2,*] Los pedidos de venta :orders se mantienen y vuelven a «A facturar».',
        'cancelled' => 'Cancelados: :orders.',
    ],
];
