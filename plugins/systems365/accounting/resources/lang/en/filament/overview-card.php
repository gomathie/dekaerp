<?php

return [
    'cash-account-line' => ':account: :amount in account currency; company total: :companyAmount (:companyCurrency)',
    'label'             => 'Accounting',
    'cash'              => 'Cash at bank (reconciled)',
    'cash-hint'         => 'Reconciled money only: a payment into a bank counts once it is matched to a statement line.',
    'to-reconcile'      => 'Bank lines to reconcile',
    'to-reconcile-hint' => 'Imported statement lines not yet matched',
    'drafts'            => 'Draft journal entries',
    'drafts-hint'       => 'Entries not yet posted',
    'attention'         => '{1} :count bank line to reconcile|[2,*] :count bank lines to reconcile',
    'reconcile'         => 'Reconcile bank',
    'chart-title' => 'Money in and out',
    'chart-total' => 'Net :amount in the last 6 months',
];
