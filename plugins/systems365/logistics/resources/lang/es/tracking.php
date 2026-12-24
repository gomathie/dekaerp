<?php

return [
    'title'        => 'Seguimiento del envío',
    'loading'      => 'Cargando su envío…',
    'shipment'     => 'Envío :number',
    'reference'    => 'Su referencia: :reference',
    'eta'          => 'Entrega prevista: :date',
    'delivered-at' => 'Entregado el :date',
    'history'      => 'Progreso',
    'no-history'   => 'Aún no hay progreso registrado.',

    'unavailable' => [
        'title'   => 'Seguimiento no disponible',
        'message' => 'Este enlace de seguimiento no es válido o ha caducado. Pida uno nuevo al remitente.',
    ],

    'mail' => [
        'track' => 'Seguir su envío',
    ],

    'notices' => [
        'eta' => 'Entrega prevista: :date.',

        'dispatched' => [
            'title' => 'Su envío :number está en camino',
            'body'  => ':company ha despachado su envío :number.',
        ],

        'out-for-delivery' => [
            'title' => 'Su envío :number está en reparto',
            'body'  => 'Su envío :number de :company está en reparto.',
        ],

        'delivered' => [
            'title' => 'Su envío :number ha sido entregado',
            'body'  => 'Su envío :number de :company ha sido entregado.',
        ],

        'failed' => [
            'title' => 'No pudimos entregar su envío :number',
            'body'  => ':company no pudo entregar su envío :number. Le contactarán para acordar la entrega.',
        ],
    ],

    'actions' => [
        'share' => [
            'label'        => 'Enlace de seguimiento',
            'heading'      => '¿Crear un enlace de seguimiento?',
            'description'  => 'Quien tenga el enlace verá el estado y el progreso de este envío, nunca sus cargos, carga ni notas. Funciona durante :days días. Cópielo ahora: solo se muestra una vez.',
            'notification' => 'Enlace de seguimiento creado. Cópielo ahora: solo se muestra una vez.',
            'whatsapp'      => 'Compartir por WhatsApp',
            'whatsapp-text' => 'Siga su envío :reference aquí: :url',
        ],
    ],
];
