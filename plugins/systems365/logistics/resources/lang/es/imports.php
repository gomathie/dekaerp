<?php

return [
    'opened-at-cutover' => 'Abierto en el corte (importado), ya :state.',

    'errors' => [
        'finished'             => 'Fila :row: el trabajo está terminado o cancelado. Solo se traslada el trabajo en curso.',
        'unknown-state'        => 'Fila :row: ":state" no es un estado posible para un trabajo abierto (:states).',
        'unknown-customer'     => 'Fila :row: no se encontró ningún contacto llamado ":customer" en esta empresa.',
        'ambiguous-customer'   => 'Fila :row: varios contactos coinciden con ":customer". Use su referencia.',
        'duplicate'            => 'Fila :row: ya existe un envío de apertura con la referencia :reference para este cliente.',
        'unknown-service-type' => 'Fila :row: no se encontró ningún tipo de servicio llamado ":type".',
    ],
];
