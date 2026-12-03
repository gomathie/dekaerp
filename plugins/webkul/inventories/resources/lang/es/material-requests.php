<?php

return [
    'errors' => [
        'locked'                 => 'Esta solicitud ya se envió. Sus líneas ya no pueden cambiar.',
        'not-draft'              => 'Solo un borrador puede enviarse para aprobación.',
        'not-submitted'          => 'Solo una solicitud en espera de aprobación puede decidirse.',
        'not-allowed'            => 'No tiene permiso para hacer esto.',
        'other-company'          => 'Esta solicitud pertenece a otra empresa.',
        'missing'                => 'Esta solicitud ya no existe.',
        'cannot-cancel'          => 'Una solicitud atendida se queda así. Cancele el traslado o el pedido de compra.',
        'reason-required'        => 'Un rechazo necesita un motivo.',
        'warehouse'              => 'Elija un almacén de esta empresa.',
        'location'               => 'Elija una ubicación interna fuera del stock de este almacén.',
        'no-lines'               => 'Añada al menos un producto.',
        'product'                => 'Cada línea necesita un producto de esta empresa.',
        'quantity'               => 'Cada línea necesita una cantidad mayor que cero.',
        'no-internal-type'       => 'Este almacén no tiene un tipo de traslado interno, así que el stock no se puede mover.',
        'vendor'                 => 'Elija un proveedor de esta empresa.',
        'vendor-required'        => 'Elija el proveedor del pedido de compra.',
        'purchases-unavailable'  => 'Compras no está disponible para esta empresa, así que el faltante no se puede pedir.',
        'cannot-order'           => 'No tiene permiso para crear un pedido de compra.',
        'no-receipt-type'        => 'Este almacén no tiene un tipo de recepción, así que no se puede preparar un pedido de compra.',
        'no-currency'            => 'Esta empresa no tiene moneda, así que no se puede preparar un pedido de compra.',
    ],
];
