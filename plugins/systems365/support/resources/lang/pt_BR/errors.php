<?php

return [
    'error'     => 'Erro :code',
    'dashboard' => 'Ir para o painel',
    'back'      => 'Voltar',
    'sign-in'   => 'Entrar',
    'retry'     => 'Tentar novamente',
    'reference' => 'Referência para o suporte: :id',

    '401' => [
        'title' => 'Entre na sua conta',
        'body'  => 'Você não está conectado ou sua sessão terminou. Entre para continuar de onde parou.',
    ],
    '403' => [
        'title' => 'Você não tem acesso a esta página',
        'body'  => 'Sua função, ou o plano da sua empresa, não a inclui. Peça ao administrador da sua empresa se precisar dela.',
    ],
    '404' => [
        'title' => 'Não encontramos essa página',
        'body'  => 'O link pode estar desatualizado, ou o registro foi excluído ou pertence a outra empresa.',
    ],
    '419' => [
        'title' => 'Esta página expirou',
        'body'  => 'Para sua segurança, uma página aberta por muito tempo expira. Volte, atualize a página e tente novamente.',
    ],
    '429' => [
        'title' => 'Muitas solicitações',
        'body'  => 'Foram enviadas muitas solicitações em pouco tempo. Aguarde um minuto e tente novamente.',
    ],
    '500' => [
        'title' => 'Algo deu errado do nosso lado',
        'body'  => 'Já fomos avisados e estamos verificando. Tente novamente em instantes.',
    ],
    '503' => [
        'title' => 'O DEKA está sendo atualizado',
        'body'  => 'Estamos instalando uma atualização. Isso costuma levar alguns minutos. Esta página voltará a funcionar em breve.',
    ],
];
