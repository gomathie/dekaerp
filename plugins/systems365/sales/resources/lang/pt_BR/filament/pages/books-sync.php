<?php

return [
    'navigation' => 'Zoho Books',
    'title'      => 'Zoho Books',
    'intro'      => 'O que você confirma, altera ou exclui no DEKA é copiado para o seu Zoho Books automaticamente. Você trabalha no DEKA. Nada volta do Zoho.',

    'connect' => [
        'heading' => 'Conectar seu Zoho Books',
        'text'    => 'Você entra na página do próprio Zoho. O DEKA nunca vê sua senha do Zoho. Clientes, faturas de clientes, pagamentos recebidos e despesas são enviados a partir de hoje.',
        'button'  => 'Conectar Zoho Books',
    ],

    'organization' => [
        'heading' => 'Qual organização?',
        'text'    => 'Sua conta Zoho tem mais de uma organização. Escolha a que recebe os dados desta empresa.',
    ],

    'record' => [
        'label'          => 'Zoho Books',
        'sent'           => 'No Zoho Books',
        'waiting'        => 'Aguardando envio',
        'failed'         => 'Não enviado ao Zoho Books',
        'failed-because' => 'Não enviado ao Zoho Books: :reason',
    ],

    'status' => [
        'connected' => 'Conectado. Enviando desde :date.',
        'paused'    => 'O limite de chamadas do Zoho foi atingido. O envio continua :time.',
        'broken'    => 'O Zoho não aceita mais a conexão. Conecte novamente para continuar; nada se perde.',
    ],

    'counts' => [
        'sent-today' => 'Enviados hoje',
        'waiting'    => 'Aguardando',
        'not-sent'   => 'Não enviados',
    ],

    'not-sent' => [
        'heading' => 'Não enviados ao Zoho',
        'none'    => 'Tudo está no Zoho.',
    ],

    'recent' => [
        'heading' => 'Últimos envios',
        'none'    => 'Nada foi enviado ainda.',
    ],

    'kinds' => [
        'customer' => 'Cliente',
        'invoice'  => 'Fatura',
        'payment'  => 'Pagamento',
        'expense'  => 'Despesa',
    ],

    'states' => [
        'sent'    => 'enviado',
        'void'    => 'anulado',
        'deleted' => 'excluído',
    ],

    'actions' => [
        'retry'              => 'Tentar de novo',
        'retry-all'          => 'Tentar tudo de novo',
        'skip'               => 'Deixar de fora',
        'skip-confirm'       => 'Deixar de fora? O DEKA não vai enviar. Lance à mão no Zoho se precisar estar lá.',
        'disconnect'         => 'Desconectar',
        'disconnect-confirm' => 'Desconectar o Zoho Books? O DEKA para de enviar. O que já está no Zoho permanece.',
        'reconnect'          => 'Conectar novamente',
        'cancel'             => 'Cancelar',
    ],

    'notices' => [
        'connected'    => 'O Zoho Books está conectado.',
        'disconnected' => 'O Zoho Books está desconectado.',
        'retrying'     => 'Enviando de novo.',
    ],

    'errors' => [
        'not-allowed'     => 'Somente um administrador da empresa pode gerenciar a conexão com o Zoho Books.',
        'not-configured'  => 'O Zoho Books ainda não está disponível. Peça ao suporte DEKA para ativá-lo.',
        'state'           => 'A resposta do Zoho não corresponde ao seu acesso. Pressione Conectar novamente.',
        'cancelled'       => 'O acesso ao Zoho não foi concluído.',
        'no-token'        => 'O Zoho não deu um acesso duradouro. Pressione Conectar novamente e permita o acesso.',
        'no-organization' => 'Esta conta Zoho não tem uma organização do Zoho Books.',
        'organization'    => 'Escolha uma das organizações listadas.',
        'sign-in'         => 'O Zoho não aceita mais a conexão. Conecte novamente.',
        'limit'           => 'O limite de chamadas do Zoho foi atingido.',
        'unavailable'     => 'O Zoho não respondeu. O DEKA tentará de novo.',
        'refused'         => 'O Zoho recusou este registro.',
        'unexpected'      => 'Algo deu errado do nosso lado. O suporte DEKA foi avisado.',
        'currency'        => 'Está em uma moeda diferente da moeda da empresa. Lance à mão no Zoho.',
        'contact'         => 'O cliente não tem nome.',
        'several-taxes'   => 'Uma linha tem mais de um imposto. Lance à mão no Zoho.',
        'tax'             => 'O Zoho não tem um imposto chamado “:name”. Dê o mesmo nome ao imposto nos dois e tente de novo.',
        'account'         => 'O Zoho não tem uma conta chamada “:name”. Dê o mesmo nome à conta nos dois e tente de novo.',
        'invoice-waiting' => 'A fatura :number ainda está sendo enviada.',
        'invoice-missing' => 'A fatura :number não está no Zoho. Lance o pagamento à mão no Zoho e deixe-o de fora aqui.',
        'shared-payment'  => 'Ele divide um pagamento do Zoho com outras faturas. Altere à mão no Zoho.',
        'total'           => 'O total é :deka no DEKA e :zoho no Zoho. Confira o desconto e o imposto e tente de novo.',
        'other-organization' => 'Esta empresa já está ligada a outra organização do Zoho. Escolha aquela, ou fale com o suporte DEKA.',
    ],
];
