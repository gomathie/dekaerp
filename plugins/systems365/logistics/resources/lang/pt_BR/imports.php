<?php

return [
    'opened-at-cutover' => 'Aberto na virada (importado), já :state.',

    'errors' => [
        'finished'             => 'Linha :row: o trabalho está concluído ou cancelado. Só o trabalho em andamento é transferido.',
        'unknown-state'        => 'Linha :row: ":state" não é um status possível para um trabalho aberto (:states).',
        'unknown-customer'     => 'Linha :row: nenhum contato chamado ":customer" foi encontrado nesta empresa.',
        'ambiguous-customer'   => 'Linha :row: vários contatos correspondem a ":customer". Use a referência deles.',
        'duplicate'            => 'Linha :row: já existe um envio de abertura com a referência :reference para este cliente.',
        'unknown-service-type' => 'Linha :row: nenhum tipo de serviço chamado ":type" foi encontrado.',
    ],
];
