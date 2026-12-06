<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Recruitment\Filament\Widgets\ApplicantChartWidget;
use Systems365\Recruitment\Filament\Widgets\ApplicantsByStageChart;
use Systems365\Recruitment\Filament\Widgets\JobPositionStatsWidget;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('recruitments');
    PluginAccess::flush();
});

/**
 * Before 2026-11-07 ApplicantChartWidget had no check, so any user could load
 * the applicant figures. Every Recruitment dashboard widget now needs its own
 * permission and the Recruitments module (GuardsDashboardWidget).
 */
it('guards each recruitment widget by permission and by the Recruitments module', function (string $widget): void {
    FilamentHelper::bootAdminPanel();

    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, []);

    expect($widget::canView())->toBeFalse();

    $permission = array_key_first(FilamentShield::getWidgets()[$widget]['permissions'] ?? []);

    expect($permission)->not->toBeNull();

    CompanyHelper::actingAsCompanyUser($company, [$permission]);

    expect($widget::canView())->toBeTrue();

    $plugin = Plugin::query()->where('name', 'recruitments')->firstOrFail();

    DB::table('company_plugin')
        ->where('company_id', $company->getKey())
        ->where('plugin_id', $plugin->getKey())
        ->delete();

    PluginAccess::flush();

    expect($widget::canView())->toBeFalse();
})->with([
    'applicant chart'     => ApplicantChartWidget::class,
    'applicants by stage' => ApplicantsByStageChart::class,
    'job position stats'  => JobPositionStatsWidget::class,
]);

/**
 * U13 (2026-12-01): with no applicants, the chart offers "Add an applicant"
 * under its heading, only to someone who may create one.
 */
it('offers add an applicant on an empty chart only to someone who may create applicants', function (): void {
    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    $company = Company::factory()->create();
    $label = __('support::filament/dashboard.empty-actions.applicant');

    CompanyHelper::actingAsCompanyUser($company, ['create_recruitment_applicant']);
    $allowed = (string) (new ApplicantsByStageChart)->getDescription()?->toHtml();

    CompanyHelper::actingAsCompanyUser($company, []);
    $refused = (new ApplicantsByStageChart)->getDescription();

    expect($allowed)->toContain($label)
        ->and($refused)->toBeNull();
});
