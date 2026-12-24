<?php

return [
    'menu' => 'Compartilhar',
    'create' => 'Link de compartilhamento',
    'heading' => 'Compartilhar link da fatura',
    'generate' => 'Gerar link',
    'warning' => 'Qualquer pessoa com o link pode ver, imprimir e baixar esta fatura até o link expirar. Envie-o apenas ao cliente.',
    'created' => 'Link criado. Copie-o agora: ele não será mostrado de novo.',
    'copy' => 'Copiar link',
    'whatsapp'      => 'Compartilhar no WhatsApp',
    'whatsapp-text' => 'Aqui está sua fatura :number: :url',
    'disable' => 'Desativar todos os links',
    'disable-description' => 'O(s) :count link(s) ativo(s) desta fatura deixarão de funcionar imediatamente.',
    'disabled' => ':count link(s) desativado(s).',
    'expiry-out-of-range' => 'Escolha uma data de expiração depois de hoje e no máximo daqui a :days dias.',
    'refused' => 'Você não pode compartilhar esta fatura. Só uma fatura de cliente lançada pode ser compartilhada, por quem pode editá-la.',
    'fields' => [
        'expires-on' => 'O link expira em',
        'expires-on-help' => 'No máximo :days dias a partir de hoje.',
    ],
    'history' => [
        'created' => ':name criou um link de compartilhamento válido até :date.',
        'revoked' => ':name desativou :count link(s) de compartilhamento.',
    ],
];
