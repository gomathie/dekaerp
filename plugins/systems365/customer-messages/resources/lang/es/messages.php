<?php

return [
    'model' => [
        'singular' => 'Mensaje',
        'plural'   => 'Mensajes',
    ],

    'navigation' => 'Mensajes',
    'new'        => 'Nuevo mensaje',

    'errors' => [
        'already-sent'    => 'Este mensaje ya salió y no se puede cambiar.',
        'too-far'         => 'Elija una fecha dentro del próximo año.',
        'too-many-tests'  => 'Demasiados mensajes de prueba. Inténtelo de nuevo en unos minutos.',
        'test-phone'      => 'Introduzca un número de móvil para la prueba, con el código del país si está en el extranjero.',
        'no-channel'      => 'Elija SMS, correo o ambos.',
        'no-body'         => 'Escriba el mensaje.',
        'no-subject'      => 'Un correo necesita un asunto.',
        'no-sms-provider' => 'Esta empresa aún no tiene cuenta de SMS. Pida a su administrador que la configure en Empresas → Correo y SMS.',
        'no-customers'    => 'Ningún cliente coincide. Elija otros clientes u otra etiqueta.',
        'not-allowed'     => 'No puede enviar mensajes para esta empresa.',
    ],

    'email' => [
        'sent-by'     => 'Enviado por :company.',
        'unsubscribe' => 'Dejar de recibir estos mensajes',
    ],

    'unsubscribe' => [
        'title'      => 'Detener mensajes',
        'body'       => 'Pulse el botón y :company dejará de enviarle mensajes por correo y SMS. Los avisos importantes sobre su cuenta aún pueden llegarle.',
        'button'     => 'Detener mensajes',
        'done-title' => 'Hecho',
        'done-body'  => ':company ya no le enviará mensajes.',
    ],

    'form' => [
        'sections' => [
            'recipients' => 'Quién lo recibe',
            'content'    => 'Mensaje',
            'when'       => 'Cuándo',
        ],

        'title'      => 'Nombre',
        'title-help' => 'Solo para usted, p. ej. "Saludo de Navidad". Los clientes no lo ven.',
        'send-sms'   => 'Enviar por SMS',
        'send-email' => 'Enviar por correo',

        'sms-warning' => [
            'heading' => 'Envíe SMS solo a clientes que los esperan',
            'body'    => 'Un SMS no deseado es spam. Los clientes se quejan, el proveedor de SMS puede bloquear su nombre de remitente y la ley da a los clientes el derecho a rechazar mensajes comerciales. Envíe lo que les sea útil, no muy a menudo.',
        ],

        'no-sms-provider' => [
            'heading' => 'No hay cuenta de SMS para esta empresa',
            'body'    => 'Los SMS salen por la cuenta de SMS propia de la empresa (por ejemplo mNotify). Pida a su administrador que la configure en Empresas → Correo y SMS.',
        ],

        'audience'         => 'Para',
        'customer'         => 'Cliente',
        'customers'        => 'Clientes',
        'foreign-customer' => 'Elija solo clientes de esta empresa.',
        'tag'              => 'Etiqueta',
        'counts'           => ':customers clientes · :mobiles con móvil · :emails con correo',
        'counts-opted-out' => '{1} :count rechazó los mensajes|[2,*] :count rechazaron los mensajes',

        'important'      => 'Aviso importante',
        'important-help' => 'Enviar también a los clientes que rechazaron los mensajes.',

        'important-warning' => [
            'heading' => 'Solo para avisos que los clientes deben recibir',
            'body'    => 'Llega a clientes que pidieron no recibir mensajes. Úselo solo para avisos de servicio, como un cierre, un cambio de dirección o un problema con su cuenta, nunca para promociones. Su nombre queda guardado con el mensaje.',
        ],

        'subject'   => 'Asunto del correo',
        'body'      => 'Mensaje',
        'body-help' => 'Inserte {name} para el nombre del cliente y {company} para el nombre de su empresa.',
        'sms-size'  => '{1} SMS: :characters caracteres, :parts parte|[2,*] SMS: :characters caracteres, :parts partes',
        'send-now'  => 'Enviar ahora',
        'schedule'  => 'Programar',
        'send-at'   => 'Enviar el',
    ],

    'view' => [
        'status'       => 'Estado',
        'channels'     => 'Enviado por',
        'audience'     => 'Para',
        'sent-at'      => 'Enviado',
        'send-at'      => 'Sale',
        'sent'         => 'Enviados',
        'failed'       => 'Fallidos',
        'skipped'      => 'Omitidos',
        'skipped-help' => 'Clientes sin número o dirección utilizable, o que rechazaron los mensajes.',
        'important'    => 'Aviso importante',
        'important-by' => 'Marcado como importante por :name',
        'content'      => 'Mensaje',
        'subject'      => 'Asunto del correo',
    ],

    'table' => [
        'title'        => 'Mensaje',
        'channels'     => 'Por',
        'audience'     => 'Para',
        'when'         => 'Cuándo',
        'status'       => 'Estado',
        'sent-summary' => ':sent enviados · :failed fallidos',

        'actions' => [
            'view'   => 'Abrir',
            'edit'   => 'Editar',
            'delete' => 'Eliminar',
        ],

        'empty' => [
            'heading'     => 'Aún no hay mensajes',
            'description' => 'Envíe un saludo, un aviso o una noticia a un cliente o a muchos, por SMS o correo.',
        ],
    ],

    'recipients' => [
        'title'            => 'Destinatarios',
        'customer'         => 'Cliente',
        'deleted-customer' => 'Contacto eliminado',
        'channel'          => 'Por',
        'address'          => 'Número o correo',
        'status'           => 'Estado',
        'sent-at'          => 'Enviado',
    ],

    'send' => [
        'schedule'                    => 'Programar',
        'send-now'                    => 'Enviar ahora',
        'confirm-schedule'            => '¿Programar este mensaje?',
        'confirm-send'                => '¿Enviar este mensaje ahora?',
        'confirm-count'               => '{0} Ningún cliente lo recibirá.|{1} Va a 1 cliente.|[2,*] Va a :count clientes.',
        'test'                        => 'Enviarme una prueba',
        'test-tooltip'                => 'Enviarme una prueba',
        'test-description'            => 'El mensaje solo le llega a usted, para ver cómo se lee.',
        'test-submit'                 => 'Enviar prueba',
        'test-phone'                  => 'Su número de móvil',
        'test-sent'                   => 'Prueba enviada',
        'test-failed'                 => 'No se pudo enviar la prueba. Revise la configuración de SMS y correo de la empresa.',
        'scheduled'                   => 'Mensaje programado',
        'sending'                     => 'El mensaje está saliendo',
        'save-draft'                  => 'Guardar borrador',
        'save-scheduled'              => 'Guardar',
        'refused'                     => 'El mensaje no se envió',
        'cancel-schedule'             => 'Detener la programación',
        'cancel-schedule-tooltip'     => 'Detener la programación y guardarlo como borrador',
        'cancel-schedule-description' => 'El mensaje no saldrá. Queda como borrador que puede enviar más tarde.',
        'cancelled'                   => 'Programación detenida. El mensaje vuelve a ser un borrador.',
    ],

    'settings' => [
        'navigation'           => 'Configuración de mensajes',
        'title'                => 'Mensajes a clientes',
        'subheading'           => 'Para :company',
        'status'               => 'Estado',
        'off-explanation'      => 'Los mensajes están desactivados para esta empresa. Actívelos para enviar SMS y correos a los clientes.',
        'on'                   => 'Activados',
        'off'                  => 'Desactivados',
        'sms-provider'         => 'Cuenta de SMS',
        'sms-provider-ready'   => 'Lista (:provider)',
        'sms-provider-missing' => 'No configurada. El correo funciona; los SMS necesitan la cuenta de SMS propia de la empresa (Empresas → Correo y SMS).',
        'sms'                  => 'SMS',
        'sms-footer'           => 'Línea añadida a cada SMS',
        'sms-footer-help'      => 'Por ejemplo cómo detener los mensajes: "Para detenerlos, llame al 024 000 0000". Los clientes no pueden responder STOP a un nombre de remitente.',
        'save'                 => 'Guardar',
        'saved'                => 'Guardado',
        'enable'               => 'Activar',
        'enable-description'   => 'El personal con permiso podrá enviar SMS y correos a los clientes de esta empresa.',
        'enabled'              => 'Los mensajes a clientes están activados',
        'disable'              => 'Desactivar',
        'disable-description'  => 'Los mensajes programados se detienen hasta que se vuelvan a activar.',
        'disabled'             => 'Los mensajes a clientes están desactivados',
    ],

    'contact' => [
        'send'              => 'Enviar mensaje',
        'stop'              => 'Detener mensajes',
        'stop-tooltip'      => 'Detener los mensajes a este cliente',
        'stop-description'  => 'Este cliente no recibirá más mensajes de su empresa, salvo los avisos importantes.',
        'stopped'           => 'Mensajes detenidos para este cliente',
        'allow'             => 'Permitir mensajes',
        'allow-tooltip'     => 'Este cliente rechazó los mensajes. Permitirlos de nuevo',
        'allow-description' => 'Hágalo solo si el cliente pidió volver a recibir mensajes.',
        'allowed'           => 'Mensajes permitidos de nuevo',
        'tab'               => 'Mensajes',
        'opted-out'         => 'Rechazó los mensajes',
        'receives'          => 'Recibe mensajes',
        'history'           => 'Últimos mensajes',
        'empty'             => 'Aún no se ha enviado ningún mensaje.',
    ],
];
