<?php

return [
    'navigation' => 'Zoho Books',
    'title'      => 'Zoho Books',
    'intro'      => 'Lo que confirma, cambia o elimina en DEKA se copia en su Zoho Books automáticamente. Usted trabaja en DEKA. Nada vuelve desde Zoho.',

    'connect' => [
        'heading' => 'Conectar su Zoho Books',
        'text'    => 'Usted inicia sesión en la página de Zoho. DEKA nunca ve su contraseña de Zoho. Los clientes, facturas de clientes, pagos recibidos y gastos se envían desde hoy.',
        'button'  => 'Conectar Zoho Books',
    ],

    'organization' => [
        'heading' => '¿Qué organización?',
        'text'    => 'Su cuenta de Zoho tiene más de una organización. Elija la que recibe los datos de esta empresa.',
    ],

    'record' => [
        'label'          => 'Zoho Books',
        'sent'           => 'En Zoho Books',
        'waiting'        => 'Pendiente de envío',
        'failed'         => 'No enviado a Zoho Books',
        'failed-because' => 'No enviado a Zoho Books: :reason',
    ],

    'status' => [
        'connected' => 'Conectado. Enviando desde el :date.',
        'paused'    => 'Se alcanzó el límite de llamadas de Zoho. El envío continúa :time.',
        'broken'    => 'Zoho ya no acepta la conexión. Conecte de nuevo para continuar; no se pierde nada.',
    ],

    'counts' => [
        'sent-today' => 'Enviados hoy',
        'waiting'    => 'En espera',
        'not-sent'   => 'No enviados',
    ],

    'not-sent' => [
        'heading' => 'No enviados a Zoho',
        'none'    => 'Todo está en Zoho.',
    ],

    'recent' => [
        'heading' => 'Últimos envíos',
        'none'    => 'Aún no se ha enviado nada.',
    ],

    'kinds' => [
        'customer' => 'Cliente',
        'invoice'  => 'Factura',
        'payment'  => 'Pago',
        'expense'  => 'Gasto',
    ],

    'states' => [
        'sent'    => 'enviado',
        'void'    => 'anulado',
        'deleted' => 'eliminado',
    ],

    'actions' => [
        'retry'              => 'Reintentar',
        'retry-all'          => 'Reintentar todo',
        'skip'               => 'Dejar fuera',
        'skip-confirm'       => '¿Dejarlo fuera? DEKA no lo enviará. Regístrelo a mano en Zoho si debe estar allí.',
        'disconnect'         => 'Desconectar',
        'disconnect-confirm' => '¿Desconectar Zoho Books? DEKA deja de enviar. Lo que ya está en Zoho se queda.',
        'reconnect'          => 'Conectar de nuevo',
        'cancel'             => 'Cancelar',
    ],

    'notices' => [
        'connected'    => 'Zoho Books está conectado.',
        'disconnected' => 'Zoho Books está desconectado.',
        'retrying'     => 'Enviando de nuevo.',
    ],

    'errors' => [
        'not-allowed'     => 'Solo un administrador de la empresa puede gestionar la conexión con Zoho Books.',
        'not-configured'  => 'Zoho Books aún no está disponible. Pida al soporte de DEKA que lo active.',
        'state'           => 'La respuesta de Zoho no coincide con su inicio de sesión. Pulse Conectar de nuevo.',
        'cancelled'       => 'El inicio de sesión en Zoho no se completó.',
        'no-token'        => 'Zoho no dio una conexión duradera. Pulse Conectar de nuevo y permita el acceso.',
        'no-organization' => 'Esta cuenta de Zoho no tiene una organización de Zoho Books.',
        'organization'    => 'Elija una de las organizaciones de la lista.',
        'sign-in'         => 'Zoho ya no acepta la conexión. Conecte de nuevo.',
        'limit'           => 'Se alcanzó el límite de llamadas de Zoho.',
        'unavailable'     => 'Zoho no respondió. DEKA lo intentará de nuevo.',
        'refused'         => 'Zoho rechazó este registro.',
        'unexpected'      => 'Algo falló de nuestro lado. El soporte de DEKA ya fue avisado.',
        'currency'        => 'Está en una moneda distinta a la de la empresa. Regístrelo a mano en Zoho.',
        'contact'         => 'Su cliente no tiene nombre.',
        'several-taxes'   => 'Una línea tiene más de un impuesto. Regístrela a mano en Zoho.',
        'tax'             => 'Zoho no tiene un impuesto llamado «:name». Dé el mismo nombre al impuesto en ambos y reintente.',
        'account'         => 'Zoho no tiene una cuenta llamada «:name». Dé el mismo nombre a la cuenta en ambos y reintente.',
        'invoice-waiting' => 'La factura :number aún se está enviando.',
        'invoice-missing' => 'La factura :number no está en Zoho. Registre el pago a mano en Zoho y déjelo fuera aquí.',
        'shared-payment'  => 'Comparte un pago de Zoho con otras facturas. Cámbielo a mano en Zoho.',
        'total'           => 'El total es :deka en DEKA y :zoho en Zoho. Revise el descuento y el impuesto y reintente.',
        'other-organization' => 'Esta empresa ya está vinculada a otra organización de Zoho. Elija esa, o contacte al soporte de DEKA.',
    ],
];
