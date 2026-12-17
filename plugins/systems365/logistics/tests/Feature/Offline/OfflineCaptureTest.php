<?php

use Systems365\Logistics\Models\OfflineSubmission;
use Systems365\Logistics\Services\OfflineCapture;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * Duplicate-safe driver submissions (plan 11 WF-12). The same client id
 * returns the stored result. Mobile Money captured this way stays pending.
 */
beforeEach(function (): void {
    LogisticsHelper::install();
});

it('returns the stored result when the same client id is sent again', function (): void {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $writes = 0;

    $first = app(OfflineCapture::class)->accept($company->id, 'client-1', 'pod', ['lines' => []], function () use (&$writes): array {
        $writes++;

        return ['ok' => true];
    });
    $second = app(OfflineCapture::class)->accept($company->id, 'client-1', 'pod', ['lines' => []], function () use (&$writes): array {
        $writes++;

        return ['ok' => false];
    });

    expect($first)->toBe(['ok' => true])
        ->and($second)->toBe(['ok' => true])
        ->and($writes)->toBe(1)
        ->and(OfflineSubmission::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(1);
});

it('marks Mobile Money captured with a client id as pending', function (): void {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    $result = app(OfflineCapture::class)->accept(
        $company->id,
        'client-momo',
        'van_sale',
        ['momo_reference' => 'MM-1'],
        fn (): array => ['invoice_id' => 9],
    );

    expect($result['momo_state'])->toBe('pending')
        ->and($result['invoice_id'])->toBe(9);
});

it('does not share a client id across companies', function (): void {
    $mine = LogisticsHelper::enable(LogisticsHelper::company());
    $theirs = LogisticsHelper::enable(LogisticsHelper::company());

    app(OfflineCapture::class)->accept($mine->id, 'shared-client', 'pod', [], fn (): array => ['company' => $mine->id]);
    $other = app(OfflineCapture::class)->accept($theirs->id, 'shared-client', 'pod', [], fn (): array => ['company' => $theirs->id]);

    expect($other['company'])->toBe($theirs->id);
});
