<?php

return [
    'verify' => 'Проверить Mobile Money',
    'errors' => [
        'no-cash-journal'     => 'У этой компании нет кассового журнала.',
        'no-momo-journal'     => 'У этой компании нет журнала Mobile Money.',
        'no-general-journal'  => 'У этой компании нет общего журнала.',
        'no-receivable'       => 'У этой компании нет счёта дебиторской задолженности для недостачи водителя.',
        'reference-required'  => 'Введите ссылку Mobile Money.',
        'reference-used'      => 'Эта ссылка Mobile Money уже проверена в этой компании.',
        'not-pending'         => 'Проверить можно только ожидающий платёж Mobile Money.',
        'not-allowed'         => 'Вы не можете проверять Mobile Money.',
        'other-company'       => 'Эта запись принадлежит другой компании.',
        'invoice-missing'     => 'Счёт этого платежа отсутствует.',
        'payment-not-found'   => 'Не удалось связать платёж с этим сбором. Ничего не записано; повторите попытку.',
        'pending-not-posted'  => 'Ожидающий платёж Mobile Money нельзя подтвердить, пока кассир его не проверит.',
    ],
];
