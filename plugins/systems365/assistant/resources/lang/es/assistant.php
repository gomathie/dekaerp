<?php

return [
    'navigation' => [
        'group' => 'Deka AI',
    ],

    'panel' => [
        'button'             => 'Deka AI',
        'greeting'           => 'Hola, soy Deka AI, su asistente de DEKA.',
        'heading'            => 'Deka AI',
        'description'        => 'Preguntas sobre el uso de DEKA, respondidas con la guía.',
        'try'                => 'Pruebe una de estas o escriba su propia pregunta:',
        'placeholder'        => 'Haga una pregunta sobre DEKA',
        'send'               => 'Enviar',
        'thinking'           => 'Buscando en la guía…',
        'sources'            => 'Según',
        'helpful'            => 'Útil',
        'not-helpful'        => 'No útil',
        'thanks'             => 'Gracias por su opinión.',
        'failed'             => 'Deka AI no pudo responder ahora. Inténtelo de nuevo en un momento o abra la Ayuda.',
        'failed-with-guide'  => 'Deka AI no pudo conectar con su servicio de IA en este momento. Estos artículos de la guía coinciden con su pregunta.',
        'failed-with-answer' => 'Deka AI no pudo conectar con su servicio de IA en este momento. Esto es lo que dice la guía:',
        'matching'           => 'Artículos de la guía que coinciden',
        'procedures'         => 'Procedimientos de su empresa',
        'new'                => 'Nueva pregunta',
        'clear'              => 'Borrar historial',
        'clear-confirm'      => '¿Eliminar todas sus conversaciones de Deka AI en esta empresa?',
        'history-cleared'    => 'Su historial de Deka AI en esta empresa se ha borrado.',
        'history'            => 'Preguntas anteriores',
        'open-help'          => 'Abrir la Ayuda',
        'disclaimer'         => 'Las respuestas vienen de la guía de DEKA y pueden ser incorrectas. Revise el artículo enlazado antes de actuar.',
        'learning-notice'    => 'Si marca una respuesta como útil, el personal de DEKA puede leer esa pregunta y respuesta para escribir una mejor respuesta para todos. No incluya nombres de personas, clientes ni importes.',
    ],

    'guide-only' => [
        'answered'   => 'Las respuestas con IA no están disponibles en este momento. Esto es lo que dice la guía:',
        'found'      => 'Las respuestas con IA aún no están disponibles. Estos son los artículos de la guía que mejor coinciden con su pregunta.',
        'none'       => 'Las respuestas con IA aún no están disponibles y ningún artículo de la guía coincide con estas palabras. Pruebe con otras palabras o abra la Ayuda.',
        'procedures' => 'Las respuestas de IA no están disponibles en este momento. Estos procedimientos de su empresa coinciden con su pregunta.',
    ],

    'suggestions' => [
        '0' => '¿Cómo registro un pago parcial en una factura?',
        '1' => '¿Cómo agrego un usuario a mi empresa?',
        '2' => '¿Qué ha cambiado en DEKA recientemente?',
    ],

    'sources' => [
        'whats-new'       => 'Novedades',
        'invoices'        => 'Facturas de clientes',
        'late-deliveries' => 'Entregas atrasadas',
        'late-receipts'   => 'Recepciones atrasadas',
        'to-receive'      => 'Órdenes de compra por recibir',
    ],

    'tables' => [
        'overdue'   => 'Facturas vencidas más antiguas',
        'number'    => 'Número',
        'customer'  => 'Cliente',
        'due'       => 'Vencimiento',
        'days-late' => 'Días de retraso',
        'owed'      => 'Pendiente',
        'reference' => 'Referencia',
        'contact'   => 'Contacto',
        'scheduled' => 'Programado',
        'supplier'  => 'Proveedor',
        'ordered'   => 'Pedido',
    ],

    'charts' => [
        'sales'           => 'Ventas',
        'purchases'       => 'Compras',
        'money-in'        => 'Dinero recibido',
        'money-out'       => 'Dinero pagado',
        'deliveries-done' => 'Entregas realizadas',
        'receipts-done'   => 'Recepciones realizadas',
        'total'           => 'Total: :amount',
    ],

    'rankings' => [
        'customers'   => 'Mejores clientes',
        'products'    => 'Productos más vendidos',
        'suppliers'   => 'Principales proveedores',
        'product'     => 'Producto',
        'sales'       => 'Ventas',
        'quantity'    => 'Cantidad',
        'orders'      => 'Pedidos',
        'sales-value' => 'Valor de ventas',
        'spent'       => 'Gastado',
        'no-name'     => 'Sin nombre',
    ],

    'blocks' => [
        'open'      => 'Abrir',
        'open-list' => 'Abrir la lista',
        'more'      => '{1} :count más sin mostrar|[2,*] :count más sin mostrar',
    ],

    'figures' => [
        'overdue' => 'Facturas vencidas',
        'owed'    => 'Pendiente de cobro',
        'drafts'  => 'Facturas en borrador',
        'open'    => 'Abrir',
    ],

    'refusals' => [
        'not-allowed'  => 'Deka AI no está disponible para usted en esta empresa.',
        'paused'       => 'Deka AI está en pausa por el momento. La Ayuda sigue funcionando.',
        'empty'        => 'Escriba primero una pregunta.',
        'too-long'     => 'La pregunta es demasiado larga. Use menos de 1.000 caracteres.',
        'rate-limited' => 'Ha hecho muchas preguntas en la última hora. Inténtelo un poco más tarde.',
        'budget'       => 'Esta empresa ha usado su asignación de Deka AI de este mes. Se renueva el próximo mes. La Ayuda sigue funcionando.',
        'not-found'    => 'Esa conversación ya no está disponible. Haga una nueva pregunta.',
        'read-only'    => 'Esta empresa está en modo de solo lectura, por lo que Deka AI no puede guardar su pregunta.',
    ],

    'conversations' => [
        'title' => 'Sus preguntas a Deka AI',
        'kept'  => 'Las conversaciones se conservan :days días después del último mensaje.',
        'empty' => 'Aún no ha preguntado nada. Use el botón Deka AI de la barra superior.',
    ],

    'settings' => [
        'title'            => 'Deka AI',
        'saved'            => 'Guardado.',
        'on'               => 'Activado',
        'off'              => 'Desactivado',
        'provider'         => 'Servicio de IA',
        'provider-ready'   => 'Listo',
        'provider-missing' => 'Aún no hay ningún servicio de IA configurado, así que Deka AI responde solo con los artículos de la guía que coinciden. Contacte con el soporte de DEKA para añadir uno.',
        'usage'            => 'Uso este mes',
        'usage-value'      => ':used de :budget tokens',
        'status-help'      => 'Al activarlo, cada persona de esta empresa cuyo rol lo permita ve el botón Deka AI en la barra superior. Las preguntas y el texto de la guía se envían al servicio de IA para redactar la respuesta.',
        'data-help'        => 'Deka AI también puede responder sobre las cifras de esta empresa, como facturas vencidas, entregas atrasadas y órdenes de compra pendientes de mercancía. Esas cifras se envían entonces al servicio de IA. Cada persona solo ve las cifras que su rol permite.',
        'data-off'         => 'No permitido. Deka AI responde solo con la guía.',
        'data-on'          => 'Permitido por :name el :date.',
        'procedures-help'  => 'Con su acuerdo, Deka AI puede responder a partir de los procedimientos publicados de su empresa. Sin él, las personas siguen viendo enlaces a los procedimientos que coinciden con su pregunta.',
        'procedures-off'   => 'No permitido. Deka AI muestra enlaces a los procedimientos que coinciden y no los lee.',

        'sections' => [
            'status'     => 'Estado',
            'data'       => 'Preguntas sobre sus propias cifras',
            'procedures' => 'Sus procedimientos',
        ],

        'actions' => [
            'enable'                 => 'Activar',
            'enable-description'     => 'Las preguntas escritas en Deka AI, y los artículos de la guía usados para responderlas, se enviarán al servicio de IA.',
            'disable'                => 'Desactivar',
            'allow-data'             => 'Permitir preguntas sobre nuestras cifras',
            'allow-data-description' => 'Las cifras de esta empresa (cantidades y totales, nunca nombres ni notas) se enviarán al servicio de IA cuando alguien pregunte por ellas. Su acuerdo queda registrado con su nombre y la fecha. Puede detenerlo en cualquier momento.',
            'stop-data'              => 'Detener las preguntas sobre nuestras cifras',
            'allow-procedures'       => 'Permitir que Deka AI lea nuestros procedimientos',
            'agree-procedures'       => 'Deka AI puede leer sus procedimientos publicados para responder preguntas. Su texto se envía al proveedor de IA.',
            'stop-procedures'        => 'Impedir que Deka AI lea nuestros procedimientos',
        ],
    ],

    'usage' => [
        'title'     => 'Uso de Deka AI',
        'running'   => 'Deka AI está funcionando.',
        'paused'    => 'Deka AI está en pausa para todas las empresas.',
        'providers' => 'Servicios de IA con clave, en el orden en que se prueban: :providers',
        'empty'     => 'Ninguna empresa ha activado Deka AI todavía.',

        'columns' => [
            'company'   => 'Empresa',
            'enabled'   => 'Activado',
            'figures'   => 'Cifras permitidas',
            'questions' => 'Preguntas este mes',
            'tokens'    => 'Tokens este mes',
            'budget'    => 'Presupuesto mensual',
        ],

        'actions' => [
            'budget'            => 'Presupuesto',
            'budget-field'      => 'Presupuesto mensual en tokens',
            'budget-help'       => 'Déjelo vacío para usar el valor por defecto de :default tokens.',
            'pause'             => 'Pausar para todos',
            'pause-description' => 'Ninguna empresa podrá hacer preguntas hasta que Deka AI se reanude. Úselo durante un incidente del servicio de IA.',
            'resume'            => 'Reanudar',
        ],
    ],
    'saved' => [
        'title'             => 'Respuestas guardadas',
        'intro'             => 'Respuestas escritas que Deka AI da cuando ningún servicio de IA puede responder: sin clave, presupuesto mensual de la empresa agotado o servicio caído. Cada respuesta se asocia a las preguntas por sus palabras. Solo texto simple: **negrita**, y las líneas que empiezan con - o 1. se convierten en listas. Los enlaces no se muestran.',
        'saved'             => 'Respuesta guardada.',
        'empty'             => 'Aún no hay respuestas guardadas',
        'empty-description' => 'Sin ellas, Deka AI responde solo con la guía.',
        'fields'            => [
            'question'      => 'Pregunta',
            'origin'        => 'Origen',
            'phrases'       => 'Otras formas de preguntar',
            'phrases-help'  => 'Una por línea. Cada una se compara por separado.',
            'answer'        => 'Respuesta',
            'answer-help'   => 'Texto simple. Use **negrita**, y empiece las líneas con - o 1. para listas. Los enlaces se quitan al mostrarla.',
            'locale'        => 'Idioma',
            'audience'      => 'Quién puede recibirla',
            'audience-help' => 'Los mismos públicos que la guía. Una respuesta para administradores nunca se muestra a otros usuarios.',
            'active'        => 'En uso',
            'used'          => 'Veces usada',
        ],
        'actions' => [
            'create'              => 'Nueva respuesta',
            'edit'                => 'Editar',
            'delete'              => 'Eliminar',
            'turn-on'             => 'Activar',
            'turn-on-many'        => '¿Activar las respuestas seleccionadas? Léalas primero: se darán a todo su público.',
            'prepare'             => 'Preparar respuestas con IA',
            'prepare-description' => 'Pregunta a la IA por cada artículo de la guía en este idioma y deja cada respuesta desactivada hasta que la haya leído. Usa crédito de IA una sola vez; las respuestas siguen funcionando cuando se acaba el crédito. No se envían datos de ninguna empresa.',
            'prepare-queued'      => ':count artículos en cola. Sus respuestas aparecen aquí a medida que están listas.',
        ],
        'origins' => [
            'written'  => 'Escrita',
            'prepared' => 'Preparada con IA',
            'learned'  => 'De una respuesta útil',
        ],
        'review' => [
            'learned'  => 'Esto viene de la pregunta de una persona. Antes de activarla, quite todo lo que se refiera a ella o a su empresa: nombres, clientes, importes.',
            'prepared' => 'Escrita por la IA a partir de la guía. Compruebe que los pasos coinciden con las pantallas antes de activarla.',
        ],
    ],
];
