<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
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
 * Inverted 2026-12-13 (Sentry DEKAERP-2R): U13 (2026-12-01) asserted "Add an
 * applicant" under an empty chart, but the Applicants resource has no create
 * page. The old test faked every missing route as '#', so it passed while
 * production threw "Route [...applicants.create] not defined" and the
 * Overview's Operations tab answered 500. An empty chart now links only to a
 * create page that exists (DashboardChartWidget asks Route::has first).
 */
it('renders an empty applicant chart without a link to a create page that does not exist', function (string $widget): void {
    FilamentHelper::bootAdminPanel();

    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, ['create_recruitment_applicant']);

    $description = (new $widget)->getDescription();
    $text = $description instanceof Htmlable ? $description->toHtml() : (string) $description;

    expect($text)->not->toContain(__('support::filament/dashboard.empty-actions.applicant'));
})->with([
    'applicant chart'     => ApplicantChartWidget::class,
    'applicants by stage' => ApplicantsByStageChart::class,
]);
