<?php

return [
    'label'       => 'Registrar un gasto',
    'heading'     => 'Registrar un gasto',
    'description' => 'Dos preguntas y se abre el formulario correcto. Lo que importa es cuándo paga, no quién lo suministró.',
    'submit'      => 'Abrir el formulario',

    'kind' => [
        'label'   => '¿Qué es?',
        'stock'   => 'Mercancía para el stock',
        'service' => 'Un servicio o gasto corriente',
        'hint'    => 'La mercancía que vende o guarda en el almacén va en una factura, para que entre en el stock. Electricidad, alquiler, combustible, reparaciones y saldo telefónico son gastos corrientes.',
    ],

    'paid' => [
        'label' => '¿Ya lo ha pagado?',
        'yes'   => 'Sí, ya pagado',
        'no'    => 'No, pagamos después',
        'hint'  => 'Pagado: un gasto, contabilizado al instante. No pagado: una factura, que figura como debida hasta que la pague.',
    ],
];
