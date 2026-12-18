<?php

use Livewire\Livewire;
use Systems365\Chatter\Livewire\ChatterPanel;
use Systems365\Project\Filament\Resources\ProjectResource;
use Systems365\Project\Models\Project;

require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * UF-044o (upstream #1719): the chatter slide-over had no close button, and on
 * a phone the back gesture left the record instead of closing the panel. Only
 * the panel's Blade view was ported; upstream's rebuilt theme CSS was not.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('projects');

    $this->company = CompanyHelper::company();

    CompanyHelper::actingAsCompanyUser($this->company);

    $this->project = Project::factory()->create(['company_id' => $this->company->id]);
});

it('gives the chatter slide-over a close button and closes it on back navigation', function () {
    $html = Livewire::test(ChatterPanel::class, [
        'record'        => $this->project,
        'resourceClass' => ProjectResource::class,
        'activityPlans' => collect(),
    ])->html();

    expect($html)->toContain('x-on:click="close()"')
        ->and($html)->toContain(__('filament::components/modal.actions.close.label'))
        ->and($html)->toContain('popstate')
        ->and($html)->toContain('chatter-header-actions');
});

it('shows no close button when the chatter is not in a slide-over', function () {
    $html = Livewire::test(ChatterPanel::class, [
        'record'        => $this->project,
        'resourceClass' => ProjectResource::class,
        'activityPlans' => collect(),
        'inModal'       => false,
    ])->html();

    expect($html)->not->toContain('x-on:click="close()"')
        ->and($html)->not->toContain('popstate');
});
