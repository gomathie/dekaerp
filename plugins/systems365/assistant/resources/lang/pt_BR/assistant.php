<?php

return [
    'navigation' => [
        'group' => 'Deka AI',
    ],

    'panel' => [
        'button'             => 'Deka AI',
        'greeting'           => 'Olá, sou o Deka AI, seu assistente do DEKA.',
        'heading'            => 'Deka AI',
        'description'        => 'Perguntas sobre o uso do DEKA, respondidas com o guia.',
        'try'                => 'Experimente uma destas ou digite sua própria pergunta:',
        'placeholder'        => 'Faça uma pergunta sobre o DEKA',
        'send'               => 'Enviar',
        'thinking'           => 'Procurando no guia…',
        'sources'            => 'Com base em',
        'helpful'            => 'Útil',
        'not-helpful'        => 'Não útil',
        'thanks'             => 'Obrigado pela opinião.',
        'failed'             => 'O Deka AI não conseguiu responder agora. Tente de novo em instantes ou abra a Ajuda.',
        'failed-with-guide'  => 'O Deka AI não conseguiu acessar o serviço de IA agora. Estes artigos do guia correspondem à sua pergunta.',
        'failed-with-answer' => 'O Deka AI não conseguiu acessar o serviço de IA agora. Veja o que diz o guia:',
        'matching'           => 'Artigos do guia correspondentes',
        'procedures'         => 'Procedimentos da sua empresa',
        'new'                => 'Nova pergunta',
        'clear'              => 'Limpar histórico',
        'clear-confirm'      => 'Excluir todas as suas conversas do Deka AI nesta empresa?',
        'history-cleared'    => 'Seu histórico do Deka AI nesta empresa foi apagado.',
        'history'            => 'Perguntas anteriores',
        'open-help'          => 'Abrir a Ajuda',
        'disclaimer'         => 'As respostas vêm do guia do DEKA e podem estar erradas. Confira o artigo indicado antes de agir.',
        'learning-notice'    => 'Se você marcar uma resposta como útil, a equipe da DEKA pode ler essa pergunta e resposta para escrever uma resposta melhor para todos. Não inclua nomes de pessoas, clientes nem valores.',
    ],

    'guide-only' => [
        'answered'   => 'As respostas com IA não estão disponíveis agora. Veja o que diz o guia:',
        'found'      => 'As respostas com IA ainda não estão disponíveis. Estes são os artigos do guia que melhor correspondem à sua pergunta.',
        'none'       => 'As respostas com IA ainda não estão disponíveis e nenhum artigo do guia corresponde a estas palavras. Tente outras palavras ou abra a Ajuda.',
        'procedures' => 'As respostas de IA não estão disponíveis agora. Estes procedimentos da sua empresa correspondem à sua pergunta.',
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

    'tables' => [
        'overdue'   => 'Faturas vencidas mais antigas',
        'number'    => 'Número',
        'customer'  => 'Cliente',
        'due'       => 'Vencimento',
        'days-late' => 'Dias de atraso',
        'owed'      => 'Em aberto',
        'reference' => 'Referência',
        'contact'   => 'Contato',
        'scheduled' => 'Agendado',
        'supplier'  => 'Fornecedor',
        'ordered'   => 'Pedido em',
    ],

    'charts' => [
        'sales'           => 'Vendas',
        'purchases'       => 'Compras',
        'money-in'        => 'Entradas',
        'money-out'       => 'Saídas',
        'deliveries-done' => 'Entregas concluídas',
        'receipts-done'   => 'Recebimentos concluídos',
        'total'           => 'Total: :amount',
    ],

    'rankings' => [
        'customers'   => 'Melhores clientes',
        'products'    => 'Produtos mais vendidos',
        'suppliers'   => 'Principais fornecedores',
        'product'     => 'Produto',
        'sales'       => 'Vendas',
        'quantity'    => 'Quantidade',
        'orders'      => 'Pedidos',
        'sales-value' => 'Valor de vendas',
        'spent'       => 'Gasto',
        'no-name'     => 'Sem nome',
    ],

    'blocks' => [
        'open'      => 'Abrir',
        'open-list' => 'Abrir a lista',
        'more'      => '{1} mais :count não exibido|[2,*] mais :count não exibidos',
    ],

    'figures' => [
        'overdue' => 'Faturas vencidas',
        'owed'    => 'Ainda a receber',
        'drafts'  => 'Faturas em rascunho',
        'open'    => 'Abrir',
    ],

    'refusals' => [
        'not-allowed'  => 'O Deka AI não está disponível para você nesta empresa.',
        'paused'       => 'O Deka AI está pausado no momento. A Ajuda continua funcionando.',
        'empty'        => 'Digite uma pergunta primeiro.',
        'too-long'     => 'A pergunta é longa demais. Use menos de 1.000 caracteres.',
        'rate-limited' => 'Você fez muitas perguntas na última hora. Tente um pouco mais tarde.',
        'budget'       => 'Esta empresa usou a cota do Deka AI deste mês. Ela recomeça no próximo mês. A Ajuda continua funcionando.',
        'not-found'    => 'Essa conversa não está mais disponível. Faça uma nova pergunta.',
        'read-only'    => 'Esta empresa está somente leitura no momento, então o Deka AI não pode salvar sua pergunta.',
    ],

    'conversations' => [
        'title' => 'Suas perguntas ao Deka AI',
        'kept'  => 'As conversas são mantidas por :days dias após a última mensagem.',
        'empty' => 'Você ainda não perguntou nada. Use o botão Deka AI na barra superior.',
    ],

    'settings' => [
        'title'            => 'Deka AI',
        'saved'            => 'Salvo.',
        'on'               => 'Ligado',
        'off'              => 'Desligado',
        'provider'         => 'Serviço de IA',
        'provider-ready'   => 'Pronto',
        'provider-missing' => 'Nenhum serviço de IA está configurado ainda, então o Deka AI responde apenas com os artigos do guia correspondentes. Fale com o suporte do DEKA para adicionar um.',
        'usage'            => 'Uso neste mês',
        'usage-value'      => ':used de :budget tokens',
        'status-help'      => 'Quando ligado, cada pessoa desta empresa cujo papel permita vê o botão Deka AI na barra superior. As perguntas e o texto do guia são enviados ao serviço de IA para escrever a resposta.',
        'data-help'        => 'O Deka AI também pode responder sobre os números desta empresa, como faturas vencidas, entregas atrasadas e pedidos de compra aguardando mercadoria. Esses números são então enviados ao serviço de IA. Cada pessoa vê apenas os números que seu papel permite.',
        'data-off'         => 'Não permitido. O Deka AI responde apenas com o guia.',
        'data-on'          => 'Permitido por :name em :date.',
        'procedures-help'  => 'Com o seu acordo, o Deka AI pode responder com base nos procedimentos publicados da sua empresa. Sem ele, as pessoas ainda veem links para os procedimentos que correspondem à pergunta.',
        'procedures-off'   => 'Não permitido. O Deka AI mostra links para os procedimentos correspondentes e não os lê.',

        'sections' => [
            'status'     => 'Situação',
            'data'       => 'Perguntas sobre seus próprios números',
            'procedures' => 'Seus procedimentos',
        ],

        'actions' => [
            'enable'                 => 'Ligar',
            'enable-description'     => 'As perguntas digitadas no Deka AI, e os artigos do guia usados para respondê-las, serão enviados ao serviço de IA.',
            'disable'                => 'Desligar',
            'allow-data'             => 'Permitir perguntas sobre nossos números',
            'allow-data-description' => 'Os números desta empresa (quantidades e totais, nunca nomes ou notas) serão enviados ao serviço de IA quando alguém perguntar por eles. Seu acordo fica registrado com seu nome e a data. Você pode interromper a qualquer momento.',
            'stop-data'              => 'Parar as perguntas sobre nossos números',
            'allow-procedures'       => 'Permitir que o Deka AI leia nossos procedimentos',
            'agree-procedures'       => 'O Deka AI pode ler seus procedimentos publicados para responder a perguntas. O texto deles é enviado ao provedor de IA.',
            'stop-procedures'        => 'Impedir que o Deka AI leia nossos procedimentos',
        ],
    ],

    'usage' => [
        'title'     => 'Uso do Deka AI',
        'running'   => 'O Deka AI está funcionando.',
        'paused'    => 'O Deka AI está pausado para todas as empresas.',
        'providers' => 'Serviços de IA com chave, na ordem em que são tentados: :providers',
        'empty'     => 'Nenhuma empresa ligou o Deka AI ainda.',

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
            'pause-description' => 'Nenhuma empresa poderá fazer perguntas até o Deka AI ser retomado. Use durante um incidente do serviço de IA.',
            'resume'            => 'Retomar',
        ],
    ],
    'saved' => [
        'title'             => 'Respostas salvas',
        'intro'             => 'Respostas escritas que o Deka AI dá quando nenhum serviço de IA pode responder: sem chave, orçamento mensal da empresa esgotado ou serviço fora do ar. Cada resposta é associada às perguntas pelas palavras. Apenas texto simples: **negrito**, e linhas que começam com - ou 1. viram listas. Links não são exibidos.',
        'saved'             => 'Resposta salva.',
        'empty'             => 'Nenhuma resposta salva ainda',
        'empty-description' => 'Sem elas, o Deka AI responde apenas com o guia.',
        'fields'            => [
            'question'      => 'Pergunta',
            'origin'        => 'Origem',
            'phrases'       => 'Outras formas de perguntar',
            'phrases-help'  => 'Uma por linha. Cada uma é comparada separadamente.',
            'answer'        => 'Resposta',
            'answer-help'   => 'Texto simples. Use **negrito**, e comece as linhas com - ou 1. para listas. Links são removidos na exibição.',
            'locale'        => 'Idioma',
            'audience'      => 'Quem pode receber',
            'audience-help' => 'Os mesmos públicos do guia. Uma resposta para administradores nunca é mostrada a outros usuários.',
            'active'        => 'Em uso',
            'used'          => 'Vezes usada',
        ],
        'actions' => [
            'create'              => 'Nova resposta',
            'edit'                => 'Editar',
            'delete'              => 'Excluir',
            'turn-on'             => 'Ativar',
            'turn-on-many'        => 'Ativar as respostas selecionadas? Leia-as antes: elas serão dadas a todo o seu público.',
            'prepare'             => 'Preparar respostas com IA',
            'prepare-description' => 'Pergunta à IA sobre cada artigo do guia neste idioma e mantém cada resposta desativada até você lê-la. Usa crédito de IA uma única vez; as respostas continuam funcionando quando o crédito acaba. Nenhum dado de empresa é enviado.',
            'prepare-queued'      => ':count artigos na fila. As respostas aparecem aqui conforme ficam prontas.',
        ],
        'origins' => [
            'written'  => 'Escrita',
            'prepared' => 'Preparada com IA',
            'learned'  => 'De uma resposta útil',
        ],
        'review' => [
            'learned'  => 'Isto veio da pergunta de uma pessoa. Antes de ativar, remova tudo sobre ela ou a empresa dela: nomes, clientes, valores.',
            'prepared' => 'Escrita pela IA a partir do guia. Confira se os passos correspondem às telas antes de ativar.',
        ],
    ],
];
