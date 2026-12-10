<?php

return [
    'navigation' => [
        'group' => 'Ask DEKA',
    ],

    'panel' => [
        'button'            => 'Ask DEKA',
        'heading'           => 'Ask DEKA',
        'description'       => 'Perguntas sobre o uso do DEKA, respondidas com o guia.',
        'try'               => 'Experimente uma destas ou digite sua própria pergunta:',
        'placeholder'       => 'Faça uma pergunta sobre o DEKA',
        'send'              => 'Enviar',
        'thinking'          => 'Procurando no guia…',
        'sources'           => 'Com base em',
        'helpful'           => 'Útil',
        'not-helpful'       => 'Não útil',
        'thanks'            => 'Obrigado pela opinião.',
        'failed'            => 'O Ask DEKA não conseguiu responder agora. Tente de novo em instantes ou abra a Ajuda.',
        'failed-with-guide' => 'O Ask DEKA não conseguiu acessar o serviço de IA agora. Estes artigos do guia correspondem à sua pergunta.',
        'matching'          => 'Artigos do guia correspondentes',
        'new'               => 'Nova pergunta',
        'clear'             => 'Limpar histórico',
        'clear-confirm'     => 'Excluir todas as suas conversas do Ask DEKA nesta empresa?',
        'history-cleared'   => 'Seu histórico do Ask DEKA nesta empresa foi apagado.',
        'history'           => 'Perguntas anteriores',
        'open-help'         => 'Abrir a Ajuda',
        'disclaimer'        => 'As respostas vêm do guia do DEKA e podem estar erradas. Confira o artigo indicado antes de agir.',
    ],

    'guide-only' => [
        'found' => 'As respostas com IA ainda não estão disponíveis. Estes são os artigos do guia que melhor correspondem à sua pergunta.',
        'none'  => 'As respostas com IA ainda não estão disponíveis e nenhum artigo do guia corresponde a estas palavras. Tente outras palavras ou abra a Ajuda.',
    ],

    'suggestions' => [
        '0' => 'Como registro um pagamento parcial em uma fatura?',
        '1' => 'Como adiciono um usuário à minha empresa?',
        '2' => 'O que mudou no DEKA recentemente?',
    ],

    'sources' => [
        'whats-new'       => 'Novidades',
        'invoices'        => 'Faturas de clientes',
        'late-deliveries' => 'Entregas atrasadas',
        'late-receipts'   => 'Recebimentos atrasados',
        'to-receive'      => 'Pedidos de compra a receber',
    ],

    'refusals' => [
        'not-allowed'  => 'O Ask DEKA não está disponível para você nesta empresa.',
        'paused'       => 'O Ask DEKA está pausado no momento. A Ajuda continua funcionando.',
        'empty'        => 'Digite uma pergunta primeiro.',
        'too-long'     => 'A pergunta é longa demais. Use menos de 1.000 caracteres.',
        'rate-limited' => 'Você fez muitas perguntas na última hora. Tente um pouco mais tarde.',
        'budget'       => 'Esta empresa usou a cota do Ask DEKA deste mês. Ela recomeça no próximo mês. A Ajuda continua funcionando.',
        'not-found'    => 'Essa conversa não está mais disponível. Faça uma nova pergunta.',
        'read-only'    => 'Esta empresa está somente leitura no momento, então o Ask DEKA não pode salvar sua pergunta.',
    ],

    'conversations' => [
        'title' => 'Suas perguntas ao Ask DEKA',
        'kept'  => 'As conversas são mantidas por :days dias após a última mensagem.',
        'empty' => 'Você ainda não perguntou nada. Use o botão Ask DEKA na barra superior.',
    ],

    'settings' => [
        'title'            => 'Ask DEKA',
        'saved'            => 'Salvo.',
        'on'               => 'Ligado',
        'off'              => 'Desligado',
        'provider'         => 'Serviço de IA',
        'provider-ready'   => 'Pronto',
        'provider-missing' => 'Nenhum serviço de IA está configurado ainda, então o Ask DEKA responde apenas com os artigos do guia correspondentes. Fale com o suporte do DEKA para adicionar um.',
        'usage'            => 'Uso neste mês',
        'usage-value'      => ':used de :budget tokens',
        'status-help'      => 'Quando ligado, cada pessoa desta empresa cujo papel permita vê o botão Ask DEKA na barra superior. As perguntas e o texto do guia são enviados ao serviço de IA para escrever a resposta.',
        'data-help'        => 'O Ask DEKA também pode responder sobre os números desta empresa, como faturas vencidas, entregas atrasadas e pedidos de compra aguardando mercadoria. Esses números são então enviados ao serviço de IA. Cada pessoa vê apenas os números que seu papel permite.',
        'data-off'         => 'Não permitido. O Ask DEKA responde apenas com o guia.',
        'data-on'          => 'Permitido por :name em :date.',

        'sections' => [
            'status' => 'Situação',
            'data'   => 'Perguntas sobre seus próprios números',
        ],

        'actions' => [
            'enable'                 => 'Ligar',
            'enable-description'     => 'As perguntas digitadas no Ask DEKA, e os artigos do guia usados para respondê-las, serão enviados ao serviço de IA.',
            'disable'                => 'Desligar',
            'allow-data'             => 'Permitir perguntas sobre nossos números',
            'allow-data-description' => 'Os números desta empresa (quantidades e totais, nunca nomes ou notas) serão enviados ao serviço de IA quando alguém perguntar por eles. Seu acordo fica registrado com seu nome e a data. Você pode interromper a qualquer momento.',
            'stop-data'              => 'Parar as perguntas sobre nossos números',
        ],
    ],

    'usage' => [
        'title'     => 'Uso do Ask DEKA',
        'running'   => 'O Ask DEKA está funcionando.',
        'paused'    => 'O Ask DEKA está pausado para todas as empresas.',
        'providers' => 'Serviços de IA com chave, na ordem em que são tentados: :providers',
        'empty'     => 'Nenhuma empresa ligou o Ask DEKA ainda.',

        'columns' => [
            'company'   => 'Empresa',
            'enabled'   => 'Ligado',
            'figures'   => 'Números permitidos',
            'questions' => 'Perguntas neste mês',
            'tokens'    => 'Tokens neste mês',
            'budget'    => 'Orçamento mensal',
        ],

        'actions' => [
            'budget'            => 'Orçamento',
            'budget-field'      => 'Orçamento mensal em tokens',
            'budget-help'       => 'Deixe vazio para o padrão de :default tokens.',
            'pause'             => 'Pausar para todos',
            'pause-description' => 'Nenhuma empresa poderá fazer perguntas até o Ask DEKA ser retomado. Use durante um incidente do serviço de IA.',
            'resume'            => 'Retomar',
        ],
    ],
];
