<?php

return [
    'menu' => 'Compartir',
    'create' => 'Enlace para compartir',
    'heading' => 'Compartir enlace de la factura',
    'generate' => 'Crear enlace',
    'warning' => 'Cualquier persona con el enlace puede ver, imprimir y descargar esta factura hasta que caduque. Envíelo solo al cliente.',
    'created' => 'Enlace creado. Cópielo ahora: no se volverá a mostrar.',
    'copy' => 'Copiar enlace',
    'whatsapp'      => 'Compartir por WhatsApp',
    'whatsapp-text' => 'Aquí está su factura :number: :url',
    'disable' => 'Desactivar todos los enlaces',
    'disable-description' => 'Los :count enlace(s) activos de esta factura dejarán de funcionar de inmediato.',
    'disabled' => ':count enlace(s) desactivado(s).',
    'expiry-out-of-range' => 'Elija una fecha de caducidad posterior a hoy y como máximo dentro de :days días.',
    'refused' => 'No puede compartir esta factura. Solo se puede compartir una factura de cliente publicada, y solo quien puede editarla.',
    'fields' => [
        'expires-on' => 'El enlace caduca el',
        'expires-on-help' => 'Como máximo :days días desde hoy.',
    ],
    'history' => [
        'created' => ':name creó un enlace para compartir válido hasta el :date.',
        'revoked' => ':name desactivó :count enlace(s) para compartir.',
    ],
];
