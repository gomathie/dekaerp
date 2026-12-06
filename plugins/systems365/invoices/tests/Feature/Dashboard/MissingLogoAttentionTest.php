<?php

use Systems365\Invoice\Filament\Overview\InvoiceAttention;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * "Add your company logo" in Needs attention (user, 2026-12-03: logos on
 * documents, like Zoho). It shows only to someone who may open the company's
 * edit page, where the logo is set, and goes away once a logo is there.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    PluginAccess::flush();
});

function missingLogoItem(): ?array
{
    $label = __('invoices::filament/pages/overview.attention.missing-logo');

    return collect(InvoiceAttention::items())->firstWhere('label', $label);
}

it('asks someone who may edit the company to add its logo, linking to the company page', function (): void {
    $company = Company::factory()->create();
    Partner::withoutGlobalScopes()->whereKey($company->partner_id)->update(['avatar' => null]);

    CompanyHelper::actingAsCompanyUser($company, ['view_security_company', 'update_security_company']);

    $item = missingLogoItem();

    expect($item)->not->toBeNull()
        ->and($item['count'])->toBe(1)
        ->and((string) $item['url'])->toContain('/companies/'.$company->getKey().'/edit');
});

it('stops asking once the company has a logo', function (): void {
    $company = Company::factory()->create();
    Partner::withoutGlobalScopes()->whereKey($company->partner_id)->update(['avatar' => 'company-logos/logo.png']);

    CompanyHelper::actingAsCompanyUser($company, ['view_security_company', 'update_security_company']);

    expect(missingLogoItem())->toBeNull();
});

it('does not ask someone who cannot edit the company', function (): void {
    $company = Company::factory()->create();
    Partner::withoutGlobalScopes()->whereKey($company->partner_id)->update(['avatar' => null]);

    CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices', 'view_any_invoice_invoice']);

    expect(missingLogoItem())->toBeNull();
});
