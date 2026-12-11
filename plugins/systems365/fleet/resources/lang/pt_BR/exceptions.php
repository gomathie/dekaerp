<?php

return [
    'not-enabled'           => 'A frota não está ativada para a empresa #:company. Um administrador pode ativá-la em Frota > Configuração > Ajustes.',
    'logistics-needs-fleet' => 'A frota não pode ser desativada enquanto a logística estiver ativada para esta empresa: as viagens usam seus veículos e motoristas. Desative primeiro a logística.',

    'downtime-reason-required'   => 'Informe por que o veículo está parado.',
    'downtime-starts-in-future'  => 'Um período parado não pode começar no futuro.',
    'downtime-already-open'      => 'Este veículo já está parado. Coloque-o de volta em serviço primeiro.',
    'downtime-overlaps'          => 'Este início cai dentro de um período parado anterior deste veículo.',
    'downtime-ends-in-future'    => 'Um veículo não pode voltar ao serviço no futuro.',
    'downtime-not-open'          => 'Este veículo não está parado.',
    'downtime-ends-before-start' => 'O veículo parou em :start, então não pode voltar ao serviço antes disso.',
    'downtime-other-company'     => 'Este veículo pertence a uma empresa da qual você não é membro.',
];
