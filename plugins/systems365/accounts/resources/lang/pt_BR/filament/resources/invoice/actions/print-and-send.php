<?php

return [
    'title'          => 'Imprimir e enviar',
    'confirms-draft' => 'Enviar confirma esta fatura: ela deixa de ser rascunho e recebe seu número.',

    'modal' => [
        'title' => 'Visualizar fatura',

        'form' => [
            'partners'         => 'Cliente',
            'subject'          => 'Assunto',
            'description'      => 'Descrição',
            'files'            => 'Anexo',
            'attach-pdf'       => 'Anexar a fatura em PDF',
            'attach-statement' => 'Anexar o extrato do cliente',
            'copy-me'          => 'Enviar uma cópia para mim (:email)',
        ],

        'action' => [
            'submit' => [
                'title' => 'Enviar',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title'   => 'Fatura enviada',
                'body'    => 'A fatura foi enviada com sucesso.',
                'sent-to' => 'Enviada para :recipients.',
            ],

            'no-recipient' => [
                'title' => 'Nada foi enviado',
                'body'  => 'Nenhum dos contatos escolhidos tem e-mail. Adicione um ao contato ou escolha outro contato.',
            ],
        ],
    ],

    'message' => [
        'subject'   => 'Fatura de :partner (Ref. :number)',
        'greeting'  => 'Prezado(a) :name,',
        'body'      => 'Sua fatura :number de :company no valor de :amount já está disponível. Por favor, providencie o pagamento o quanto antes.',
        'bank'      => 'Ao efetuar o pagamento, informe a referência :number para a conta :account.',
        'questions' => 'Se tiver alguma dúvida, fique à vontade para entrar em contato.',
        'regards'   => 'Atenciosamente,',
    ],

    'card' => [
        'invoice'      => 'Fatura :number',
        'amount'       => 'Valor',
        'balance'      => 'Saldo devedor',
        'invoice-date' => 'Data da fatura',
        'due-date'     => 'Data de vencimento',
    ],
];
