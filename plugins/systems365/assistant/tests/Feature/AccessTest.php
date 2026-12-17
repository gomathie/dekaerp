<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\Assistant\Filament\Pages\AskDeka;
use Systems365\Assistant\Filament\Pages\ManageSettings;
use Systems365\Assistant\Filament\Pages\Usage;
use Systems365\Assistant\Livewire\AskDekaPanel;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Services\RoleTemplateProvisioner;

require_once __DIR__.'/../Helpers/AssistantHelper.php';

beforeEach(function (): void {
    AssistantHelper::install();
    FilamentHelper::bootAdminPanel();
});

/**
 * Plan 02 §4: three switches, all required (the company's grant, its own
 * switch, the platform pause), then the person (membership, then the page
 * permission or Company Admin).
 */
it('generates the page permissions the assistant pages check', function (): void {
    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)
        ->toContain(AssistantAccess::USE_PERMISSION)
        ->toContain(AssistantAccess::SETTINGS_PERMISSION)
        ->toContain('page_assistant_usage');
});

it('stays off for a company until its own switch is turned on', function (): void {
    $company = AssistantHelper::company();
    $user = AssistantHelper::user($company);

    expect(AssistantAccess::mayUse($user, $company->id))->toBeFalse()
        ->and(AskDeka::canAccess())->toBeFalse();

    AssistantHelper::enable($company);

    expect(AssistantAccess::mayUse($user, $company->id))->toBeTrue()
        ->and(AskDeka::canAccess())->toBeTrue();
});

it('needs the company grant even when the switch is on', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    expect(AssistantAccess::mayUse($user, $company->id))->toBeTrue();

    DB::table('company_plugin')
        ->where('company_id', $company->id)
        ->where('plugin_id', Plugin::query()->where('name', 'assistant')->value('id'))
        ->delete();
    PluginAccess::flush();

    expect(AssistantAccess::mayUse($user, $company->id))->toBeFalse()
        ->and(AssistantAccess::mayManage($user, $company->id))->toBeFalse();
});

it('refuses a person without the permission, and a member of another company', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $other = AssistantHelper::enable(AssistantHelper::company());

    $clerk = AssistantHelper::user($company, []);
    expect(AssistantAccess::mayUse($clerk, $company->id))->toBeFalse();

    $outsider = AssistantHelper::user($other);
    expect(AssistantAccess::mayUse($outsider, $company->id))->toBeFalse()
        ->and(AssistantAccess::mayUse($outsider, $other->id))->toBeTrue();
});

it('opens the settings page only with its permission, even while switched off', function (): void {
    $company = AssistantHelper::company();

    AssistantHelper::user($company, [AssistantAccess::USE_PERMISSION]);
    expect(ManageSettings::canAccess())->toBeFalse();

    AssistantHelper::user($company, [AssistantAccess::SETTINGS_PERMISSION]);
    expect(ManageSettings::canAccess())->toBeTrue()
        ->and(AssistantAccess::enabledFor($company->id))->toBeFalse();
});

it('keeps the usage page to Super Admins', function (): void {
    $company = AssistantHelper::company();

    AssistantHelper::user($company, ['page_assistant_usage', AssistantAccess::SETTINGS_PERMISSION]);

    expect(Usage::canAccess())->toBeFalse();
});

it('gives every role template the permission to use Deka AI', function (): void {
    $templates = (new ReflectionClassConstant(RoleTemplateProvisioner::class, 'EXTRA_PERMISSIONS'))->getValue();

    expect($templates)->not->toBeEmpty();

    foreach ($templates as $permissions) {
        expect($permissions)->toContain(AssistantAccess::USE_PERMISSION);
    }
});

/**
 * User, 2026-12-11: the assistant is named "Deka AI" and stays in the top
 * bar, at the top right, "as it was". A floating "Need help?" button at the
 * bottom right was tried the same day and removed; this pins both. The empty
 * panel greets the person by that name before its suggested questions.
 */
it('shows Deka AI in the top bar only, never as a floating button', function (): void {
    $company = AssistantHelper::company();
    AssistantHelper::user($company);
    filament()->setCurrentPanel('admin');

    expect((string) FilamentView::renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER))->toBe('');

    AssistantHelper::enable($company);

    expect((string) FilamentView::renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER))->toContain('Deka AI')
        ->and((string) FilamentView::renderHook(PanelsRenderHook::BODY_END))->not->toContain('ask-deka')
        ->and(view()->exists('assistant::launcher'))->toBeFalse()
        ->and(__('assistant::assistant.panel.button'))->toBe('Deka AI');

    Livewire::test(AskDekaPanel::class)
        ->assertSee('Deka AI')
        ->assertSee(__('assistant::assistant.panel.try'));
});

/**
 * Sentry DEKAERP-2S (2026-12-16): the open-conversation event arrived without
 * an id and the page answered 500. A missing or malformed id is ignored.
 */
it('ignores an open-conversation event without a usable id', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    AssistantHelper::user($company);

    Livewire::test(AskDekaPanel::class)
        ->dispatch('ask-deka-open')
        ->assertSet('conversationId', null)
        ->assertNotDispatched('open-modal')
        ->dispatch('ask-deka-open', conversation: 'abc')
        ->assertSet('conversationId', null)
        ->dispatch('ask-deka-open', conversation: 7)
        ->assertSet('conversationId', 7)
        ->assertDispatched('open-modal', id: 'ask-deka');
});
