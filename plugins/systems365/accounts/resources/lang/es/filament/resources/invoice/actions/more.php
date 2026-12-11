<?php

return [
    'menu' => 'Más',

    'clone' => [
        'label'             => 'Duplicar',
        'heading'           => '¿Duplicar esta factura?',
        'description'       => 'Se crea una nueva factura en borrador con el mismo cliente y las mismas líneas, con fecha de hoy y el tipo de cambio de hoy. No se contabiliza nada.',
        'done'              => 'Factura en borrador creada. Revísela y confírmela cuando esté lista.',
        'refused'           => 'No puede crear facturas en la empresa de esta factura.',
        'archived-customer' => 'Este cliente fue archivado. Restáurelo antes de duplicar la factura.',
        'history'           => 'Creada como copia de :number.',
    ],
];
