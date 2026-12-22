<?php

return [
    'not-passed'            => 'No superado: :checks.',
    'not-waiting'           => 'Este lote no espera un control.',
    'own-order'             => 'Un turno crea su propia orden de producción. Envíe el producto.',
    'shift-exists'          => 'Este turno ya está registrado para ese día.',
    'material-not-used'     => 'Uno de los materiales no se usa para este producto.',
    'material-missing'      => 'Indique la cantidad usada de: :products.',
    'key-required'          => 'Envíe un encabezado Idempotency-Key con cada escritura.',
    'below-stock'           => 'Cargado por debajo del stock registrado; la oficina revisará el conteo.',
    'loaded-at-range'       => 'La hora de carga debe estar dentro de las últimas 72 horas.',
    'collected-at-range'    => 'La hora en que se recibió el dinero debe estar dentro de las últimas 72 horas.',
    'day-closed'            => 'Este día está cerrado. Abra el turno otro día.',
    'day-future'            => 'Este día aún no ha llegado.',
    'shift-no-product'      => 'Cree primero los productos iniciales (Fábrica de agua, Configuración).',
    'shift-taken'           => 'Este turno ya está abierto para ese día.',
    'shift-needs-bagger'    => 'Añada primero al menos un embolsador.',
    'exchanges-above-waste' => 'Los cambios superan el desperdicio contado. Revise uno de los dos.',
    'difference-source'     => [
        'BagCheck'     => 'Control de bolsas',
        'FactoryDay'   => 'Día de fábrica',
        'GateHandover' => 'Entrega',
    ],
];
