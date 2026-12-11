<?php

return [
    'title'    => 'Estado de cuenta del cliente',
    'customer' => 'Cliente: :name',
    'as-of'    => 'Al :date',
    'currency' => 'Moneda: :currency',
    'total'    => 'Total pendiente',
    'empty'    => 'No hay nada abierto: este cliente no debe nada.',
    'ageing'   => 'Antigüedad',
    'note'     => 'Las facturas suman al saldo; las notas de crédito y los pagos aún no conciliados lo reducen.',
    'file'     => 'estado-de-cuenta-:name',

    'columns' => [
        'date'         => 'Fecha',
        'number'       => 'Número',
        'due'          => 'Vencimiento',
        'days-overdue' => 'Días de atraso',
        'amount'       => 'Importe',
        'balance'      => 'Saldo pendiente',
    ],

    'buckets' => [
        'current'  => 'Al día',
        'period_1' => '1–30 días',
        'period_2' => '31–60 días',
        'period_3' => '61–90 días',
        'older'    => 'Más de 90 días',
        'total'    => 'Total',
    ],
];
