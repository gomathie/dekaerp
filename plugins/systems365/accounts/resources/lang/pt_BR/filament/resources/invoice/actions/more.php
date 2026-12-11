<?php

return [
    'menu' => 'Mais',

    'clone' => [
        'label'             => 'Duplicar',
        'heading'           => 'Duplicar esta fatura?',
        'description'       => 'Uma nova fatura em rascunho é criada com o mesmo cliente e as mesmas linhas, com data de hoje e a taxa de câmbio de hoje. Nada é lançado.',
        'done'              => 'Fatura em rascunho criada. Confira e confirme quando estiver pronta.',
        'refused'           => 'Você não pode criar faturas na empresa desta fatura.',
        'archived-customer' => 'Este cliente foi arquivado. Restaure-o antes de duplicar a fatura.',
        'history'           => 'Criada como cópia de :number.',
    ],
];
