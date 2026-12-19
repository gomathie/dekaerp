<?php

return [
    'note-state' => [
        'open'      => 'Aberta',
        'used'      => 'Adicionada às etapas',
        'dismissed' => 'Descartada',
    ],

    'checks' => [
        'mark'             => 'Marcar como ainda correto',
        'mark-heading'     => 'Este procedimento ainda está correto?',
        'mark-description' => 'A próxima verificação é contada a partir de hoje.',
        'marked'           => 'Marcado como ainda correto.',
        'not-allowed'      => 'Somente o responsável ou um editor pode marcar este procedimento como verificado.',
        'not-published'    => 'Somente um procedimento publicado pode ser verificado.',
        'checked-by'       => 'Verificado por :name em :date',
        'checked-on'       => 'Verificado em :date',
    ],

    'notes' => [
        'add'             => 'Adicionar uma nota',
        'add-heading'     => 'Adicionar uma nota a esta etapa',
        'add-description' => 'Conte aos editores o que você aprendeu ao fazer. Eles decidem se entra nas etapas.',
        'send'            => 'Enviar nota',
        'body'            => 'O que os editores devem saber?',
        'photo'           => 'Foto (opcional)',
        'sent'            => 'Obrigado. Os editores verão sua nota.',
        'not-allowed'     => 'Você não pode adicionar notas a este procedimento.',
        'archived'        => 'Este procedimento está arquivado e não aceita mais notas.',
        'not-editor'      => 'Somente um editor desta empresa pode tratar as notas de campo.',
        'not-found'       => 'Esta nota não existe mais.',
        'already-handled' => 'Esta nota já foi tratada.',
        'body-length'     => 'Escreva uma nota de no máximo :max caracteres.',
        'too-many'        => 'Você adicionou muitas notas na última hora. Tente novamente mais tarde.',
        'title'           => 'Notas de campo (:count)',
        'someone'         => 'Alguém',
        'on-step'         => 'Na etapa :step',
        'on-procedure'    => 'No procedimento',
        'view-photo'      => 'Ver foto',
        'use'             => 'Adicionar às etapas',
        'dismiss'         => 'Descartar',
        'dismiss-heading' => 'Descartar esta nota?',
        'dismissed'       => 'Nota descartada.',
    ],

    'overview' => [
        'label'             => 'Procedimentos',
        'overdue'           => 'Verificações atrasadas',
        'due-soon'          => 'Verificações nesta semana',
        'notes'             => 'Notas de campo a revisar',
        'attention-overdue' => '{1} :count procedimento com verificação atrasada|[0,*] :count procedimentos com verificação atrasada',
        'attention-notes'   => '{1} :count nota de campo a revisar|[0,*] :count notas de campo a revisar',
    ],

    'review' => [
        'title'   => 'A revisar',
        'overdue' => 'Verificação atrasada',
        'notes'   => '{1} :count nota de campo|[0,*] :count notas de campo',
    ],
];
