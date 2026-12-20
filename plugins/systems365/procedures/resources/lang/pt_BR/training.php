<?php

return [
    'navigation' => 'Trilhas',
    'new'        => 'Nova trilha',

    'form' => [
        'name'            => 'Nome',
        'description'     => 'Para que serve esta trilha',
        'procedures'      => 'Procedimentos, em ordem',
        'procedures-help' => 'Somente procedimentos publicados. Arraste para mudar a ordem.',
        'procedure'       => 'Procedimento',
        'add-procedure'   => 'Adicionar um procedimento',
        'roles'           => 'Funções',
        'roles-help'      => 'Todas as pessoas desta empresa com uma destas funções.',
        'users'           => 'Pessoas',
    ],

    'table' => [
        'name'       => 'Trilha',
        'procedures' => 'Procedimentos',
        'people'     => 'Atribuída a',
        'empty'      => 'Nenhuma trilha ainda.',
    ],

    'team' => [
        'title'       => 'Progresso da equipe',
        'person'      => 'Pessoa',
        'progress'    => ':done de :total',
        'started'     => 'Começou em :date',
        'not-started' => 'Não começou',
        'no-access'   => 'Sem acesso aos procedimentos',
        'nobody'      => 'Ninguém foi atribuído ainda.',
    ],

    'library' => [
        'your-training' => 'Seu treinamento',
        'team-training' => 'Treinamento da equipe',
        'progress'      => ':done de :total lidos',
        'next'          => 'Próximo: :title',
        'finished'      => 'Concluído',
        'people'        => '{1} :count pessoa|[0,*] :count pessoas',
        'manage'        => 'Gerenciar trilhas',
    ],

    'read' => [
        'confirm'   => 'Eu li isto',
        'confirmed' => 'Obrigado. Sua leitura foi registrada.',
        'already'   => 'Você leu esta versão.',
    ],

    'saved'   => 'Trilha salva.',
    'deleted' => 'Trilha excluída.',

    'dropped-title' => 'Algumas pessoas ou funções foram deixadas de fora',
    'dropped'       => 'Não podem mais ser atribuídas aqui: :names. Salve a trilha para removê-las.',

    'errors' => [
        'not-allowed'         => 'Você não pode gerenciar trilhas de treinamento nesta empresa.',
        'track-not-found'     => 'Esta trilha não existe mais.',
        'name'                => 'Dê à trilha um nome de no máximo 255 caracteres.',
        'description'         => 'Limite a descrição a 2000 caracteres.',
        'too-many'            => 'É demais para uma trilha.',
        'procedure-not-found' => 'Escolha somente procedimentos publicados desta empresa.',
        'role-not-found'      => 'Escolha somente funções existentes nesta empresa.',
        'user-not-member'     => 'Escolha somente membros ativos desta empresa.',
        'not-in-track'        => 'Este procedimento não está em nenhuma das suas trilhas.',
        'changed'             => 'Este procedimento mudou enquanto você lia. Leia-o novamente e confirme.',
    ],
];
