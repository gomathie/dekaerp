<?php

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\URL;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Filament\Widgets\MonthlySalesChart;
use Systems365\Sale\Filament\Widgets\SalesPersonPerformanceChart;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    PluginAccess::flush();

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

/**
 * @param  class-string  $class
 */
function emptySalesChart(string $class): object
{
    $widget = new $class;

    // A period with no sales at all.
    $widget->pageFilters = ['startDate' => '1999-01-01', 'endDate' => '1999-01-31'];

    return $widget;
}

function chartDescriptionText(object $widget): string
{
    $description = $widget->getDescription();

    return $description instanceof Htmlable ? $description->toHtml() : (string) $description;
}

/**
 * U13 (2026-12-01): an empty chart said only "No data for this period". It
 * now offers the dashboard tables' next step, "Create a quotation", under its
 * heading, and only to someone who may create one. A chart's own caption
 * stays in front of the link.
 */
it('offers create a quotation on an empty sales chart to someone who may create one', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['create_sale_quotation', 'view_any_sale_quotation']);

    $label = __('support::filament/dashboard.empty-actions.quotation');

    expect(chartDescriptionText(emptySalesChart(MonthlySalesChart::class)))->toContain($label)
        ->and(chartDescriptionText(emptySalesChart(SalesPersonPerformanceChart::class)))
        ->toStartWith(e(__('sales::filament/widgets/sales-dashboard.sales-value')))
        ->toContain($label);
});

it('offers nothing on an empty sales chart to someone who may not create quotations', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), []);

    expect(chartDescriptionText(emptySalesChart(MonthlySalesChart::class)))
        ->not->toContain(__('support::filament/dashboard.empty-actions.quotation'))
        ->and(emptySalesChart(SalesPersonPerformanceChart::class)->getDescription())
        ->toBe(__('sales::filament/widgets/sales-dashboard.sales-value'));
});
