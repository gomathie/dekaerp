<?php

return [
    'label'           => 'Write off',
    'heading'         => 'Write off the balance',
    'description'     => 'The :amount still due is closed against :account, and the invoice is marked paid. This cannot be done for part of the balance.',
    'done'            => 'Balance written off.',
    'reason-required' => 'Give a reason for the write-off. It is kept in the invoice\'s history.',
    'reason-too-long' => 'The reason can be at most :max characters.',
    'refused'         => 'You cannot write off this invoice. Only a company administrator may, and only a posted invoice with a balance due.',
    'no-account'      => 'Choose this company\'s write-off account on the company page (Write-off account) first.',
    'no-journal'      => 'This company has no general journal to record the write-off in. Add one under Accounting configuration.',
    'nothing-due'     => 'Nothing is left to write off on this invoice.',
    'not-settled'     => 'The write-off did not settle the invoice, so nothing was recorded.',
    'entry-label'     => 'Write-off of :number',
    'history'         => ':name wrote off :amount. Reason: :reason',

    'fields' => [
        'date'   => 'Date',
        'reason' => 'Reason',
    ],
];
