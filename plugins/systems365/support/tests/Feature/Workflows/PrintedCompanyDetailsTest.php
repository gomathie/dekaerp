<?php

use Systems365\Support\Models\Company;
use Systems365\Support\Support\PrintedDocument;

require_once __DIR__.'/../../Helpers/SecurityHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
});

/**
 * Owner, 2026-12-26: every filled detail prints by default; a company may
 * tick details to leave off its printed documents (`companies.print_hidden`).
 */
it('prints every filled company detail unless the company hides it', function (): void {
    $company = Company::factory()->create([
        'tax_id'  => 'C0012345678',
        'phone'   => '+233 30 212 3456',
        'email'   => 'info@northstar.example',
        'website' => 'https://northstar.example',
    ]);

    expect(PrintedDocument::company($company))
        ->tax_id->toBe('C0012345678')
        ->phone->toBe('+233 30 212 3456')
        ->email->toBe('info@northstar.example');

    $company->update(['print_hidden' => ['tax_id', 'phone']]);

    expect(PrintedDocument::company($company->fresh()))
        ->tax_id->toBeNull()
        ->phone->toBeNull()
        ->email->toBe('info@northstar.example')
        ->website->toBe('https://northstar.example')
        ->name->toBe($company->name);
});

/**
 * A `json` column has no equality operator in PostgreSQL, so `select distinct
 * companies.*` failed (SQLSTATE 42883) and the invitation sign-up page
 * answered 500. The column is `jsonb` since 2026-12-29.
 */
it('lets companies be selected distinct with print choices stored', function (): void {
    $company = Company::factory()->create(['print_hidden' => ['tax_id']]);

    $rows = Company::query()->withoutGlobalScopes()->distinct()->whereKey($company->getKey())->get();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->print_hidden)->toBe(['tax_id']);
});

/**
 * UF-053g (idea of upstream #1792): the company page previews a printed
 * document with the unsaved colour and detail choices. The preview uses the
 * same rules as printing, keeps only known detail names, and never changes
 * the saved company.
 */
it('previews a document with unsaved print choices without changing the company', function (): void {
    $company = Company::factory()->create([
        'phone'        => '+233 30 212 3456',
        'email'        => 'info@northstar.example',
        'color'        => '#123456',
        'print_hidden' => [],
    ]);

    $sample = PrintedDocument::sample($company, [
        'color'        => '#0f766e',
        'print_hidden' => ['phone', 'not-a-detail'],
    ]);

    expect($sample['accent'])->toBe('#0f766e')
        ->and($sample['company']['phone'])->toBeNull()
        ->and($sample['company']['email'])->toBe('info@northstar.example')
        ->and($sample['lines'])->toHaveCount(2)
        ->and($company->fresh()->print_hidden)->toBe([])
        ->and($company->fresh()->color)->toBe('#123456');

    $html = view('support::pdfs.document', ['document' => $sample])->render();

    expect($html)->toContain(e($company->name))
        ->not->toContain('+233 30 212 3456');
});

it('refuses a colour that is not plain hex in the preview', function (): void {
    $sample = PrintedDocument::sample(Company::factory()->create(), ['color' => 'red;} body{display:none']);

    expect($sample['accent'])->toBe('#1f2937');
});
