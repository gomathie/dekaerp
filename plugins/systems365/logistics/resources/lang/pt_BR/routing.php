<?php

return [
    'relation' => [
        'title'   => 'Paradas',
        'columns' => [
            'sequence' => 'Ordem',
            'type'     => 'Tipo',
            'shipment' => 'Remessa',
            'place'    => 'Local',
            'distance' => 'Distância (km)',
            'eta'      => 'Chegada prevista',
            'locked'   => 'Travada',
            'state'    => 'Estado',
        ],
    ],

    'actions' => [
        'planRoute' => [
            'label'        => 'Planejar distâncias',
            'heading'      => 'Planejar distâncias e horários de chegada',
            'description'  => 'Pede ao servidor de rotas a distância e o tempo de condução entre as paradas, na ordem atual.',
            'notification' => 'Distâncias e horários de chegada planejados.',
        ],
        'optimiseRoute' => [
            'label'        => 'Sugerir ordem das paradas',
            'heading'      => 'Sugerir uma ordem mais curta',
            'description'  => 'Reordena as paradas não travadas nem visitadas, mantendo cada coleta antes da sua entrega, e depois planeja as distâncias.',
            'notification' => 'Paradas reordenadas e planejadas.',
        ],
        'moveUp' => [
            'label'        => 'Subir',
            'notification' => 'Parada movida para cima.',
        ],
        'moveDown' => [
            'label'        => 'Descer',
            'notification' => 'Parada movida para baixo.',
        ],
        'lock' => [
            'label'        => 'Travar',
            'notification' => 'Parada travada no lugar.',
        ],
        'unlock' => [
            'label'        => 'Destravar',
            'notification' => 'Parada destravada.',
        ],
        'editLeg' => [
            'label'         => 'Distância e posição',
            'distance'      => 'Distância desde a parada anterior (km)',
            'distance-help' => 'Informada à mão. A distância planejada da viagem é a soma das suas paradas.',
            'latitude'      => 'Latitude',
            'longitude'     => 'Longitude',
            'notification'  => 'Parada salva.',
        ],
    ],

    'refused' => 'Não foi possível fazer isso',

    'fields' => [
        'planned-distance' => 'Distância planejada (km)',
        'planned-duration' => 'Tempo de condução planejado (minutos)',
        'routing-source'   => 'Planejado por',
    ],

    'settings' => [
        'section'               => 'Planejamento de rotas',
        'description'           => 'As paradas sempre podem ser ordenadas e medidas à mão. Um servidor de rotas adiciona distâncias planejadas, horários de chegada e uma ordem de paradas sugerida.',
        'provider'              => 'Planejamento de rotas',
        'osrm-url'              => 'Endereço do servidor de rotas',
        'osrm-url-help'         => 'Endereço HTTPS do seu próprio servidor OSRM. Deixe vazio para usar o servidor da plataforma, se houver.',
        'platform-server'       => 'O servidor de rotas da plataforma é usado.',
        'geoapify-key'          => 'Chave de API do Geoapify',
        'geoapify-key-help'     => 'Crie uma chave em geoapify.com. Ela é guardada criptografada e nunca mais é exibida. Deixe vazio para manter a chave salva.',
        'geoapify-key-saved'    => 'Há uma chave salva. Digite uma nova para substituí-la.',
        'geoapify-platform-key' => 'A chave Geoapify da plataforma é usada.',
        'geoapify-mode'         => 'Tipo de veículo para as rotas',
        'geoapify-modes'        => [
            'drive'                 => 'Carro ou van',
            'light_truck'           => 'Caminhão leve (3,5 t)',
            'medium_truck'          => 'Caminhão médio (7,5 t)',
            'truck'                 => 'Caminhão (22 t)',
            'heavy_truck'           => 'Caminhão pesado (40 t)',
            'long_truck'            => 'Caminhão longo (34 m)',
            'truck_dangerous_goods' => 'Caminhão de cargas perigosas',
        ],
    ],

    'refusals' => [
        'no-neighbour'            => 'Não há parada para trocar nessa direção.',
        'stop-locked'             => 'Uma parada travada não pode ser movida. Destrave-a primeiro.',
        'stop-visited'            => 'Uma parada já visitada não pode ser movida.',
        'delivery-before-pickup'  => 'Uma entrega não pode vir antes da coleta da mesma remessa.',
        'negative-distance'       => 'Uma distância não pode ser negativa.',
        'bad-coordinates'         => 'Informe latitude e longitude, dentro dos intervalos válidos.',
        'manual-cannot-plan'      => 'Esta empresa planeja rotas à mão. Escolha primeiro um servidor de rotas nas configurações de Logística.',
        'too-few-stops'           => 'Uma viagem precisa de pelo menos duas paradas para planejar uma rota.',
        'missing-coordinates'     => 'Estas paradas ainda não têm posição: :stops.',
        'locked-order-impossible' => 'As paradas travadas não deixam nenhuma ordem que mantenha cada coleta antes da sua entrega.',
        'not-on-trip'             => 'Essa parada não está em nenhuma viagem.',
        'trip-closed'             => 'A rota de uma viagem concluída ou cancelada não pode mudar.',
        'provider-unreachable'    => 'Não foi possível contatar o servidor de rotas. Tente novamente mais tarde.',
        'provider-failed'         => 'O servidor de rotas não conseguiu planejar esta rota.',
        'too-many-stops'          => 'O servidor de rotas planeja no máximo :max paradas por vez.',
        'url-not-https'           => 'O endereço do servidor de rotas deve começar com https://.',
        'url-has-credentials'     => 'O endereço do servidor de rotas não pode conter usuário nem senha.',
        'url-demo-server'         => 'O servidor público de demonstração do OSRM não é para produção. Use seu próprio servidor.',
        'url-not-public'          => 'O endereço do servidor de rotas deve ser um endereço público da internet.',
        'osrm-needs-url'          => 'Informe o endereço do servidor de rotas.',
        'geoapify-needs-key'      => 'Informe a chave de API do Geoapify.',
        'geoapify-key-format'     => 'Uma chave de API do Geoapify tem apenas letras, dígitos, hífens e sublinhados.',
        'geoapify-test-failed'    => 'Não foi possível verificar a chave com o Geoapify, então nada foi salvo. :reason',
        'geoapify-key-refused'    => 'O Geoapify recusou a chave de API. Verifique a chave e seu plano Geoapify.',
    ],

    'integration' => [
        'title'              => 'Geoapify (planejamento de rotas)',
        'description'        => 'A chave Geoapify da DEKA, usada por todas as empresas que planejam rotas com Geoapify sem chave própria.',
        'status'             => 'Chave',
        'status-saved'       => 'Salva aqui',
        'status-environment' => 'Do ambiente do servidor',
        'status-none'        => 'Não definida',
        'tested-at'          => 'Última verificação',
        'key'                => 'Chave de API Geoapify',
        'key-help'           => 'A chave é verificada com uma chamada à Geoapify antes de ser salva. Ela é guardada criptografada e nunca mais é exibida.',
        'saved'              => 'Chave Geoapify verificada e salva',
        'removed'            => 'Chave Geoapify removida',

        'actions' => [
            'set'                => 'Definir chave',
            'remove'             => 'Remover chave',
            'remove-description' => 'Empresas sem chave própria usarão a chave do ambiente do servidor, ou o planejamento manual se não houver nenhuma.',
        ],
    ],
];
