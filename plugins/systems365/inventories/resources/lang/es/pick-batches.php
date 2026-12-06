<?php

return [
    'pick-list' => [
        'empty' => 'Este lote no tiene líneas para preparar.',
    ],
    'errors' => [
        'membership-locked'  => 'Las entregas solo se pueden añadir mientras el lote es un borrador.',
        'not-draft'          => 'Solo un lote en borrador se puede iniciar.',
        'not-started'        => 'Inicie el lote antes de validarlo.',
        'empty'              => 'Añada al menos una entrega.',
        'delivery-forbidden' => 'No tiene permiso para validar esta entrega.',
        'not-ready'          => 'Esta entrega ya no está lista para validarse.',
        'cannot-cancel'      => 'Este lote ya no se puede cancelar.',
        'already-validated'  => 'Una entrega de este lote ya está validada, así que el lote no se puede cancelar.',
        'not-eligible'       => 'Solo una entrega lista de este almacén puede unirse al lote.',
        'already-batched'    => 'Esta entrega ya está en un lote abierto.',
        'missing'            => 'Este lote ya no existe.',
        'not-allowed'        => 'No tiene permiso para hacer esto.',
        'other-company'      => 'Este lote pertenece a otra empresa.',
    ],
];
