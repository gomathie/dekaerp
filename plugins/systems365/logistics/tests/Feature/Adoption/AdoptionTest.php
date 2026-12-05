<?php

use Illuminate\Support\Facades\Gate;
use Systems365\Logistics\Exceptions\LogisticsNotEnabledException;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\CompanyProvisioner;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Logistics\Support\LogisticsSequences;
use Systems365\Product\Models\Category;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Sequence;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
});

it('keeps Logistics off for a company until an admin enables it', function () {
    $company = LogisticsHelper::company();

    expect(LogisticsAccess::enabledFor($company->id))->toBeFalse()
        ->and(CompanySetting::withoutGlobalScopes()->where('company_id', $company->id)->exists())->toBeFalse()
        ->and(Product::withoutGlobalScopes()->where('company_id', $company->id)->where('reference', 'like', 'LOG-%')->exists())->toBeFalse();
});

it('enables one company without enabling any other', function () {
    $a = LogisticsHelper::company();
    $b = LogisticsHelper::company();

    LogisticsHelper::enable($a);

    expect(LogisticsAccess::enabledFor($a->id))->toBeTrue()
        ->and(LogisticsAccess::enabledFor($b->id))->toBeFalse()
        ->and(fn () => LogisticsAccess::ensureEnabled($b->id))->toThrow(LogisticsNotEnabledException::class);
});

it('hides Logistics from users of a company that has not enabled it', function () {
    $a = LogisticsHelper::enable(LogisticsHelper::company());
    $b = LogisticsHelper::company();
    $permissions = ['view_any_logistics_shipment', 'create_logistics_shipment'];

    CompanyHelper::actingAsCompanyUser($b, $permissions);

    expect(Gate::allows('viewAny', Shipment::class))->toBeFalse()
        ->and(Gate::allows('create', Shipment::class))->toBeFalse();

    CompanyHelper::actingAsCompanyUser($a, $permissions);

    expect(Gate::allows('viewAny', Shipment::class))->toBeTrue();
});

it('provisions per-company numbering, default products and settings once', function () {
    $company = LogisticsHelper::company();
    $provisioner = app(CompanyProvisioner::class);

    $provisioner->enable($company);
    $provisioner->enable($company);
    $provisioner->provision($company);

    $products = Product::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->where('reference', 'like', 'LOG-%')
        ->pluck('reference')
        ->sort()
        ->values()
        ->all();

    expect($products)->toBe(collect(array_keys(CompanyProvisioner::SERVICE_PRODUCTS))->sort()->values()->all())
        ->and(Sequence::withoutGlobalScopes()->where('company_id', $company->id)->whereIn('code', LogisticsSequences::CODES)->count())->toBe(3)
        ->and(Sequence::withoutGlobalScopes()->whereNull('company_id')->whereIn('code', LogisticsSequences::CODES)->count())->toBe(0)
        ->and(CompanySetting::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(1);
});

it('files service products under the requested company category while acting in another company', function () {
    $companyA = LogisticsHelper::company();
    $companyB = LogisticsHelper::company();

    $categoryA = Category::withoutGlobalScopes()->where('company_id', $companyA->id)->whereNull('parent_id')->firstOrFail();
    $categoryB = Category::withoutGlobalScopes()->where('company_id', $companyB->id)->whereNull('parent_id')->firstOrFail();

    CompanyHelper::actingAsCompanyUser($companyA);

    // Provisioned as nobody, with A still the session company: a company A
    // user may not write into B since UF-025 (2026-11-16); provisioning runs
    // from staff or from Company::created. The point - B's own category, not
    // the session's - still holds.
    CompanyHelper::asNobody(fn () => app(CompanyProvisioner::class)->provision($companyB));

    $products = Product::withoutGlobalScopes()
        ->where('company_id', $companyB->id)
        ->where('reference', 'like', 'LOG-%')
        ->get();

    expect($products)->toHaveCount(count(CompanyProvisioner::SERVICE_PRODUCTS))
        ->and($products->pluck('category_id')->unique()->all())->toBe([$categoryB->id])
        ->and($products->pluck('category_id')->contains($categoryA->id))->toBeFalse();
});

it('reports missing accounting setup instead of creating it', function () {
    $company = LogisticsHelper::company();

    $problems = app(CompanyProvisioner::class)->readiness($company);

    expect($problems)->toContain('missing-sale-journal')
        ->and($problems)->toContain('missing-purchase-journal');

    LogisticsHelper::enable($company);

    expect(CompanySetting::forCompany($company->id)->invoice_journal_id)->toBeNull();
});

it('keeps data but refuses changes after a company disables Logistics', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    LogisticsHelper::disable($company);

    CompanyHelper::actingAsCompanyUser($company, ['view_logistics_shipment', 'update_logistics_shipment']);

    expect(Shipment::withoutGlobalScopes()->whereKey($shipment->id)->exists())->toBeTrue()
        ->and(LogisticsAccess::enabledFor($company->id))->toBeFalse()
        ->and(Gate::allows('view', $shipment))->toBeTrue()
        ->and(Gate::allows('update', $shipment))->toBeFalse();

    LogisticsHelper::enable($company);

    expect(Gate::allows('update', $shipment))->toBeTrue();
});
