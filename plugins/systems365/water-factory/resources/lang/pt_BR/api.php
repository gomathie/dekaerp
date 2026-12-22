<?php

return [
    'not-passed'         => 'Não aprovado: :checks.',
    'not-waiting'        => 'Este lote não está aguardando uma verificação.',
    'own-order'          => 'Um turno cria a sua própria ordem de produção. Envie o produto.',
    'shift-exists'       => 'Este turno já está registrado para esse dia.',
    'material-not-used'  => 'Um dos materiais não é usado neste produto.',
    'material-missing'   => 'Informe a quantidade usada de: :products.',
    'key-required'       => 'Envie um cabeçalho Idempotency-Key em cada gravação.',
    'below-stock'        => 'Carregado abaixo do estoque registrado; o escritório vai conferir a contagem.',
    'loaded-at-range'    => 'O horário de carga deve estar nas últimas 72 horas.',
    'collected-at-range' => 'O horário em que o dinheiro foi recebido deve estar nas últimas 72 horas.',
    'difference-source'  => [
        'BagCheck'     => 'Conferência de sacos',
        'FactoryDay'   => 'Dia de fábrica',
        'GateHandover' => 'Entrega',
    ],
];
