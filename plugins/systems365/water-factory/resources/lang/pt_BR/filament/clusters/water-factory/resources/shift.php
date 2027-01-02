<?php

return [
    'saved'      => 'Turno salvo.',
    'navigation' => [
        'title' => 'Produção por turno',
    ],
    'form' => [
        'fields' => [
            'produced-on'       => 'Data',
            'shift-name'        => 'Turno',
            'work-center'       => 'Linha',
            'product'           => 'Produto',
            'good-bags'         => 'Sacos bons',
            'rejected-sachets'  => 'Sachês rejeitados',
            'film-used'         => 'Filme usado (kg)',
            'film-lot'          => 'Lote do filme',
            'packing-used'      => 'Sacos de embalagem usados',
            'packaging-waste'   => 'Sacos externos danificados',
            'from-register'     => 'Preenchido pelo registro de ensacadores.',
            'labels-used'       => 'Etiquetas usadas',
            'downtime-minutes'  => 'Parada (minutos)',
            'downtime-reason'   => 'Motivo da parada',
            'notes'             => 'Notas',
            'state'             => 'Estado',
            'started-by'        => 'Iniciado por',
            'started-at'        => 'Iniciado em',
            'lot'               => 'Lote',
            'order'             => 'Ordem de fabricação',
        ],
    ],
    'table' => [
        'columns' => [
            'produced-on' => 'Data',
            'shift-name'  => 'Turno',
            'product'     => 'Produto',
            'good-bags'   => 'Sacos bons',
            'lot'         => 'Lote',
            'state'       => 'Estado',
        ],
    ],
    'infolist' => [
        'materials' => [
            'issued'   => 'Sacos entregues',
            'expected' => 'Sacos esperados de volta',
            'check'    => 'Última conferência de sacos',
            'none'     => 'Ainda sem conferência de sacos',
            'variance' => 'Diferença',
        ],
        'sections' => [
            'materials' => 'Materiais e conferência de sacos',
            'shift'     => 'Turno',
        ],
    ],
    'actions' => [
        'issue-materials' => [
            'label'        => 'Entregar materiais',
            'heading'      => 'Entregar materiais',
            'description'  => 'Move rolos de filme e sacos externos do estoque para o chão de produção.',
            'bags'         => 'Sacos externos',
            'rolls'        => 'Rolos de filme',
            'notification' => 'Materiais entregues',
        ],
        'return-materials' => [
            'label'          => 'Receber sacos devolvidos',
            'heading'        => 'Contar os sacos que voltaram',
            'description'    => 'Sacos esperados de volta: :expected',
            'bags'           => 'Sacos contados de volta',
            'rolls'          => 'Rolos de filme não usados devolvidos',
            'notification'   => 'Devolução registrada. Diferença de sacos: :variance',
            'notification-0' => 'Devolução registrada. Os sacos batem.',
        ],
        'submit' => [
            'label'              => 'Enviar',
            'notification'       => 'Turno enviado. O lote fica retido para a qualidade.',
            'notification-ready' => 'Turno enviado. Os sacos estão prontos para venda.',
            'film-beyond-issued' => 'Este turno usou :kg kg de filme a mais do que foi entregue. Confira o filme usado ou registre no controle de sacos. Enviar mesmo assim?',
        ],
        'reverse' => [
            'label'        => 'Reverter',
            'reason'       => 'Motivo',
            'notification' => 'Turno revertido',
        ],
    ],
    'register' => [
        'title'  => 'Registro de ensacadores',
        'fields' => [
            'bagger'          => 'Ensacador',
            'assigned'        => 'Sacos entregues',
            'unused-returned' => 'Sacos não usados devolvidos',
            'finished'        => 'Prontos',
            'exchanged'       => 'Sacos danificados trocados',
            'exchanged-help'  => 'Apenas informativo: a contagem de perdas do turno é a que vale.',
        ],
        'exchanges-warning' => 'Os sacos trocados somam mais que a contagem de perdas do turno. Confira um dos dois.',
        'actions'           => [
            'add' => 'Adicionar ensacador',
        ],
    ],
];
