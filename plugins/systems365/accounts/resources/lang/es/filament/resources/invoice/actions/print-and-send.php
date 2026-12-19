<?php

return [
    'title'          => 'Imprimir y enviar',
    'confirms-draft' => 'Al enviarla, esta factura se confirma: deja de ser borrador y recibe su número.',

    'modal' => [
        'title' => 'Vista previa de la factura',

        'form' => [
            'partners'         => 'Cliente',
            'subject'          => 'Asunto',
            'description'      => 'Descripción',
            'files'            => 'Adjunto',
            'attach-pdf'       => 'Adjuntar la factura en PDF',
            'attach-statement' => 'Adjuntar el estado de cuenta del cliente',
            'copy-me'          => 'Enviarme una copia (:email)',
        ],

        'action' => [
            'submit' => [
                'title' => 'Enviar',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title'   => 'Factura enviada',
                'body'    => 'La factura se ha enviado correctamente.',
                'sent-to' => 'Enviada a :recipients.',
            ],

            'no-recipient' => [
                'title' => 'No se envió nada',
                'body'  => 'Ninguno de los contactos elegidos tiene correo electrónico. Añada uno al contacto o elija otro contacto.',
            ],
        ],
    ],

    'message' => [
        'subject'   => 'Factura de :partner (Ref. :number)',
        'greeting'  => 'Estimado/a :name:',
        'body'      => 'Su factura :number de :company por :amount ya está disponible. Le rogamos que realice el pago lo antes posible.',
        'bank'      => 'Al realizar el pago, indique la referencia :number para la cuenta :account.',
        'questions' => 'Si tiene alguna pregunta, no dude en contactarnos.',
        'regards'   => 'Atentamente,',
    ],

    'card' => [
        'invoice'      => 'Factura :number',
        'amount'       => 'Importe',
        'balance'      => 'Saldo pendiente',
        'invoice-date' => 'Fecha de factura',
        'due-date'     => 'Fecha de vencimiento',
    ],
];
