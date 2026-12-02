<?php

return [
    'linked-order' => [
        'label' => 'Orden de compra',
    ],

    'goods' => [
        'label'    => 'Mercancía',
        'waiting'  => 'Pendiente de recibir',
        'received' => 'Recibida',
        'confirm'  => 'Marcar como recibida la mercancía de la orden de compra de esta factura. El stock sube al instante.',
    ],

    'landed-cost' => [
        'label'       => 'Añadir al costo del stock',
        'heading'     => 'Añadir flete, aranceles o despacho al costo del stock',
        'description' => 'Los cargos elegidos se reparten entre la mercancía recibida en los envíos elegidos, según su valor. La mercancía aún en stock cuesta más; la ya vendida suma al costo de ventas.',
        'lines'       => 'Cargos de esta factura',
        'orders'      => 'Envío (orden de compra)',
        'orders-hint' => 'Cada envío lleva su propio flete, aranceles y despacho. La orden de esta factura viene seleccionada.',
        'submit'      => 'Añadir al costo del stock',
        'done'        => 'Añadido al costo del stock.',
        'applied'     => 'Añadido al costo del stock',
        'entry'       => 'Costo de importación :bill → :orders',
        'reversed'    => 'Costo de importación de :bill revertido',

        'split-for'           => 'Repartir :charge',
        'split-label'         => 'Repartir',
        'description-expense' => 'Este pago (aranceles, gastos de puerto) se reparte entre la mercancía recibida en los envíos elegidos. La mercancía aún en stock cuesta más; la ya vendida suma al costo de ventas.',

        'split' => [
            'value'    => 'Por valor',
            'quantity' => 'Por cantidad',
            'weight'   => 'Por peso',
            'equal'    => 'A partes iguales',
        ],

        'summary' => [
            'title'          => 'Costo de importación',
            'charge'         => 'Cargo',
            'split'          => 'Reparto',
            'amount'         => 'Importe',
            'total'          => 'Costo de importación total',
            'product'        => 'Producto',
            'quantity'       => 'Recibido',
            'goods-unit'     => 'Mercancía por unidad',
            'landed-unit'    => 'Importación por unidad',
            'total-unit'     => 'Costo por unidad',
            'shipment-total' => 'Total del envío',
        ],

        'errors' => [
            'not-available'         => 'Los costos de importación requieren una factura de proveedor confirmada en una empresa que valora el stock con cada movimiento.',
            'not-allowed'           => 'No puede modificar esta factura.',
            'no-lines'              => 'Elija al menos un cargo de esta factura que aún no esté en el costo del stock.',
            'no-orders'             => 'Elija un envío con mercancía recibida.',
            'not-available-expense' => 'Los costos de importación requieren un gasto contabilizado en una empresa que valora el stock con cada movimiento.',
            'not-allowed-expense'   => 'No puede modificar este gasto.',
            'no-weight'             => 'Los envíos elegidos no tienen peso de producto. Indique el peso en los productos o reparta de otra forma.',
            'no-goods'              => 'Los envíos elegidos no tienen mercancía recibida con valor sobre el que repartir el costo.',
        ],
    ],
];
