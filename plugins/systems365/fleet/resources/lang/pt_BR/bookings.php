<?php

return [
    'navigation' => [
        'title' => 'Reservas de veículos',
    ],
    'empty' => [
        'heading'     => 'Ainda não há reservas de veículos',
        'description' => 'Reserve um veículo e ele aparecerá aqui.',
    ],
    'table' => [
        'vehicle'       => 'Veículo',
        'requester'     => 'Pedida por',
        'driver'        => 'Motorista',
        'driver-needed' => 'Precisa de motorista',
        'starts-at'     => 'De',
        'ends-at'       => 'Até',
        'purpose'       => 'Uso',
        'state'         => 'Situação',
        'distance'      => 'Distância',
        'damage'        => 'Dano',
    ],
    'notices' => [
        'requested' => [
            'title' => 'Reserva de veículo para analisar',
            'body'  => ':requester pede :vehicle de :from até :until.',
        ],
        'approved' => [
            'title' => 'Reserva de veículo aprovada',
            'body'  => 'Sua reserva de :vehicle de :from até :until foi aprovada.',
        ],
        'refused' => [
            'title' => 'Reserva de veículo recusada',
            'body'  => 'Sua reserva de :vehicle de :from até :until foi recusada.',
        ],
        'cancelled' => [
            'title' => 'Reserva de veículo cancelada',
            'body'  => 'Sua reserva de :vehicle de :from até :until foi cancelada.',
        ],
        'no-show' => [
            'title' => 'Reserva de veículo não utilizada',
            'body'  => 'Sua reserva de :vehicle a partir de :from não foi retirada e foi liberada.',
        ],
        'late' => [
            'title' => 'Veículo não devolvido no prazo',
            'body'  => ':vehicle, reservado por :requester até :until, não foi devolvido.',
        ],
        'rescheduled' => [
            'title' => 'Reserva de veículo alterada',
            'body'  => 'Sua reserva de :vehicle agora vai de :from até :until.',
        ],
        'damaged' => [
            'title' => 'Dano em veículo informado',
            'body'  => ':requester informou um dano em :vehicle na devolução.',
        ],
        'driver-assigned' => [
            'title' => 'Motorista designado para uma reserva de veículo',
            'body'  => 'Você dirige para :requester em :vehicle de :from até :until.',
        ],
    ],
    'form' => [
        'fields' => [
            'starts-at'           => 'De',
            'ends-at'             => 'Até',
            'purpose'             => 'Finalidade',
            'destination'         => 'Destino',
            'reason'              => 'Motivo',
            'needs-driver'        => 'Preciso de motorista',
            'needs-driver-helper' => 'Deixe desmarcado se você for dirigir. É preciso uma CNH válida; se a empresa mantém cadastro de motoristas, a sua é verificada.',
            'passengers'          => 'Passageiros',
            'vehicle'             => 'Veículo',
            'vehicle-helper'      => 'Somente veículos livres durante todo o período são listados.',
            'vehicle-none'        => 'Escolha as datas primeiro. Se nenhum veículo aparecer, nenhum está livre nesse período.',
        ],
    ],
    'create' => [
        'title'    => 'Reservar um veículo',
        'sent'     => 'Pedido enviado. Você será avisado da decisão.',
        'approved' => 'Reserva aprovada.',
    ],
    'tabs' => [
        'mine'   => 'Minhas reservas',
        'review' => 'Para analisar',
        'all'    => 'Todas as reservas',
    ],
    'actions' => [
        'approve' => [
            'label'         => 'Aprovar',
            'heading'       => 'Aprovar esta reserva',
            'note'          => 'Nota para quem pediu (opcional)',
            'driver'        => 'Motorista',
            'driver-helper' => 'Opcional. Só aparecem motoristas livres durante toda a reserva.',
            'done'          => 'Reserva aprovada.',
        ],
        'change-driver' => [
            'label'   => 'Trocar motorista',
            'heading' => 'Trocar o motorista',
            'helper'  => 'Deixe vazio para remover o motorista. Só aparecem motoristas livres durante toda a reserva.',
            'done'    => 'Motorista atualizado.',
        ],
        'refuse' => [
            'label'   => 'Recusar',
            'heading' => 'Recusar esta reserva',
            'reason'  => 'Motivo (enviado a quem pediu)',
            'done'    => 'Reserva recusada.',
        ],
        'cancel' => [
            'label'   => 'Cancelar reserva',
            'heading' => 'Cancelar esta reserva',
            'reason'  => 'Motivo (enviado a quem pediu)',
            'done'    => 'Reserva cancelada.',
        ],
        'pick-up' => [
            'label'   => 'Retirar',
            'heading' => 'Retirar o veículo',
            'done'    => 'Veículo retirado.',
        ],
        'return' => [
            'label'   => 'Devolver',
            'heading' => 'Devolver o veículo',
            'damage'  => 'Algo foi danificado?',
            'note'    => 'Observação (obrigatória se houver dano)',
            'done'    => 'Veículo devolvido.',
        ],
        'odometer' => 'Hodômetro',
        'photos'   => 'Fotos',
        'fuel'     => 'Nível de combustível',
    ],
    'vehicle' => [
        'book' => 'Reservar este veículo',
        'tab'  => 'Reservas',
    ],
    'maintenance' => [
        'name' => 'Dano informado na devolução de :vehicle',
    ],
    'mail' => [
        'open' => 'Abrir as reservas de veículos',
    ],
    'calendar' => [
        'title' => 'Calendário',
        'list'  => 'Lista',
        'moved' => 'Reserva alterada.',
    ],
];
