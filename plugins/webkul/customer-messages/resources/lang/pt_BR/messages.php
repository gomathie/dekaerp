<?php

return [
    'model' => [
        'singular' => 'Mensagem',
        'plural'   => 'Mensagens',
    ],

    'navigation' => 'Mensagens',
    'new'        => 'Nova mensagem',

    'errors' => [
        'already-sent'    => 'Esta mensagem já foi enviada e não pode mais ser alterada.',
        'too-far'         => 'Escolha uma data dentro do próximo ano.',
        'too-many-tests'  => 'Muitas mensagens de teste. Tente novamente em alguns minutos.',
        'test-phone'      => 'Informe um número de celular para o teste, com o código do país se estiver no exterior.',
        'no-channel'      => 'Escolha SMS, e-mail ou ambos.',
        'no-body'         => 'Escreva a mensagem.',
        'no-subject'      => 'Um e-mail precisa de assunto.',
        'no-sms-provider' => 'Esta empresa ainda não tem conta de SMS. Peça ao seu administrador para configurá-la em Empresas → E-mail e SMS.',
        'no-customers'    => 'Nenhum cliente corresponde. Escolha outros clientes ou outra etiqueta.',
        'not-allowed'     => 'Você não pode enviar mensagens para esta empresa.',
    ],

    'email' => [
        'sent-by'     => 'Enviado por :company.',
        'unsubscribe' => 'Parar de receber estas mensagens',
    ],

    'unsubscribe' => [
        'title'      => 'Parar mensagens',
        'body'       => 'Clique no botão e :company deixará de lhe enviar mensagens por e-mail e SMS. Avisos importantes sobre sua conta ainda podem chegar.',
        'button'     => 'Parar mensagens',
        'done-title' => 'Pronto',
        'done-body'  => ':company não lhe enviará mais mensagens.',
    ],

    'form' => [
        'sections' => [
            'recipients' => 'Quem recebe',
            'content'    => 'Mensagem',
            'when'       => 'Quando',
        ],

        'title'      => 'Nome',
        'title-help' => 'Só para você, por ex. "Saudação de Natal". Os clientes não veem.',
        'send-sms'   => 'Enviar por SMS',
        'send-email' => 'Enviar por e-mail',

        'sms-warning' => [
            'heading' => 'Envie SMS só para clientes que esperam recebê-los',
            'body'    => 'SMS indesejado é spam. Os clientes reclamam, o provedor de SMS pode bloquear seu nome de remetente e a lei dá aos clientes o direito de recusar mensagens de marketing. Envie o que for útil para eles, sem exagerar na frequência.',
        ],

        'no-sms-provider' => [
            'heading' => 'Sem conta de SMS para esta empresa',
            'body'    => 'O SMS sai pela conta de SMS da própria empresa (por exemplo mNotify). Peça ao seu administrador para configurá-la em Empresas → E-mail e SMS.',
        ],

        'audience'         => 'Para',
        'customer'         => 'Cliente',
        'customers'        => 'Clientes',
        'foreign-customer' => 'Escolha apenas clientes desta empresa.',
        'tag'              => 'Etiqueta',
        'counts'           => ':customers clientes · :mobiles com celular · :emails com e-mail',
        'counts-opted-out' => '{1} :count recusou mensagens|[2,*] :count recusaram mensagens',

        'important'      => 'Aviso importante',
        'important-help' => 'Enviar também aos clientes que recusaram mensagens.',

        'important-warning' => [
            'heading' => 'Só para avisos que os clientes precisam receber',
            'body'    => 'Isto chega a clientes que pediram para não receber mensagens. Use apenas para avisos de serviço, como um fechamento, uma mudança de endereço ou um problema na conta, nunca para promoções. Seu nome fica registrado com a mensagem.',
        ],

        'subject'   => 'Assunto do e-mail',
        'body'      => 'Mensagem',
        'body-help' => 'Insira {name} para o nome do cliente e {company} para o nome da sua empresa.',
        'sms-size'  => '{1} SMS: :characters caracteres, :parts parte|[2,*] SMS: :characters caracteres, :parts partes',
        'send-now'  => 'Enviar agora',
        'schedule'  => 'Agendar',
        'send-at'   => 'Enviar em',
    ],

    'view' => [
        'status'       => 'Situação',
        'channels'     => 'Enviado por',
        'audience'     => 'Para',
        'sent-at'      => 'Enviado',
        'send-at'      => 'Sai em',
        'sent'         => 'Enviadas',
        'failed'       => 'Com falha',
        'skipped'      => 'Ignoradas',
        'skipped-help' => 'Clientes sem número ou endereço utilizável, ou que recusaram mensagens.',
        'important'    => 'Aviso importante',
        'important-by' => 'Marcado como importante por :name',
        'content'      => 'Mensagem',
        'subject'      => 'Assunto do e-mail',
    ],

    'table' => [
        'title'        => 'Mensagem',
        'channels'     => 'Por',
        'audience'     => 'Para',
        'when'         => 'Quando',
        'status'       => 'Situação',
        'sent-summary' => ':sent enviadas · :failed com falha',

        'actions' => [
            'view'   => 'Abrir',
            'edit'   => 'Editar',
            'delete' => 'Excluir',
        ],

        'empty' => [
            'heading'     => 'Nenhuma mensagem ainda',
            'description' => 'Envie uma saudação, um aviso ou uma novidade para um cliente ou para muitos, por SMS ou e-mail.',
        ],
    ],

    'recipients' => [
        'title'            => 'Destinatários',
        'customer'         => 'Cliente',
        'deleted-customer' => 'Contato excluído',
        'channel'          => 'Por',
        'address'          => 'Número ou e-mail',
        'status'           => 'Situação',
        'sent-at'          => 'Enviado',
    ],

    'send' => [
        'schedule'                    => 'Agendar',
        'send-now'                    => 'Enviar agora',
        'confirm-schedule'            => 'Agendar esta mensagem?',
        'confirm-send'                => 'Enviar esta mensagem agora?',
        'confirm-count'               => '{0} Nenhum cliente vai recebê-la.|{1} Vai para 1 cliente.|[2,*] Vai para :count clientes.',
        'test'                        => 'Enviar um teste para mim',
        'test-tooltip'                => 'Enviar um teste para mim',
        'test-description'            => 'A mensagem vai só para você, para ver como fica.',
        'test-submit'                 => 'Enviar teste',
        'test-phone'                  => 'Seu número de celular',
        'test-sent'                   => 'Teste enviado',
        'test-failed'                 => 'Não foi possível enviar o teste. Verifique as configurações de SMS e e-mail da empresa.',
        'scheduled'                   => 'Mensagem agendada',
        'sending'                     => 'A mensagem está saindo',
        'save-draft'                  => 'Salvar rascunho',
        'save-scheduled'              => 'Salvar',
        'refused'                     => 'A mensagem não foi enviada',
        'cancel-schedule'             => 'Parar agendamento',
        'cancel-schedule-tooltip'     => 'Parar o agendamento e manter como rascunho',
        'cancel-schedule-description' => 'A mensagem não será enviada. Ela fica como rascunho para enviar depois.',
        'cancelled'                   => 'Agendamento parado. A mensagem voltou a ser rascunho.',
    ],

    'settings' => [
        'navigation'           => 'Configurações de mensagens',
        'title'                => 'Mensagens para clientes',
        'subheading'           => 'Para :company',
        'status'               => 'Situação',
        'off-explanation'      => 'As mensagens estão desligadas para esta empresa. Ligue-as para enviar SMS e e-mails aos clientes.',
        'on'                   => 'Ligadas',
        'off'                  => 'Desligadas',
        'sms-provider'         => 'Conta de SMS',
        'sms-provider-ready'   => 'Pronta (:provider)',
        'sms-provider-missing' => 'Não configurada. O e-mail funciona; o SMS precisa da conta de SMS da própria empresa (Empresas → E-mail e SMS).',
        'sms'                  => 'SMS',
        'sms-footer'           => 'Linha adicionada a cada SMS',
        'sms-footer-help'      => 'Por exemplo como parar as mensagens: "Para parar, ligue para 024 000 0000". Os clientes não podem responder STOP a um nome de remetente.',
        'save'                 => 'Salvar',
        'saved'                => 'Salvo',
        'enable'               => 'Ligar',
        'enable-description'   => 'A equipe com permissão poderá enviar SMS e e-mails aos clientes desta empresa.',
        'enabled'              => 'As mensagens para clientes estão ligadas',
        'disable'              => 'Desligar',
        'disable-description'  => 'As mensagens agendadas param até que as mensagens sejam ligadas de novo.',
        'disabled'             => 'As mensagens para clientes estão desligadas',
    ],

    'contact' => [
        'send'              => 'Enviar mensagem',
        'stop'              => 'Parar mensagens',
        'stop-tooltip'      => 'Parar as mensagens para este cliente',
        'stop-description'  => 'Este cliente não receberá mais mensagens da sua empresa, exceto avisos importantes.',
        'stopped'           => 'Mensagens paradas para este cliente',
        'allow'             => 'Permitir mensagens',
        'allow-tooltip'     => 'Este cliente recusou mensagens. Permitir de novo',
        'allow-description' => 'Faça isso apenas se o cliente pediu para voltar a receber mensagens.',
        'allowed'           => 'Mensagens permitidas de novo',
        'tab'               => 'Mensagens',
        'opted-out'         => 'Recusou mensagens',
        'receives'          => 'Recebe mensagens',
        'history'           => 'Últimas mensagens',
        'empty'             => 'Nenhuma mensagem enviada ainda.',
    ],
];
