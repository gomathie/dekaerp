<?php

namespace Systems365\Assistant\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Assistant\Models\CompanySetting;
use Systems365\Assistant\Services\AssistantService;
use Systems365\Assistant\Services\ProviderChain;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Assistant\Support\ProcedureAnswers;
use Systems365\Support\Filament\Clusters\Settings;

/**
 * Ask DEKA for the current company: the company's own switch and its
 * agreement to send figures (AQ4).
 *
 * Open while Ask DEKA is off (this is where it is switched on), but only
 * with the company's Assistant grant and to someone AssistantAccess::mayManage()
 * admits: an administrator of this company, or a member whose role holds
 * page_assistant_manage_settings. canAccess() replaces HasPageShield's, so
 * that permission is checked inside mayManage(), never skipped.
 */
class ManageSettings extends Page
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $slug = 'assistant/settings';

    protected static ?string $cluster = Settings::class;

    protected static ?int $navigationSort = 40;

    public static function canAccess(): bool
    {
        return AssistantAccess::mayManage(auth()->user(), AssistantAccess::currentCompanyId());
    }

    protected static function getPagePermission(): ?string
    {
        return AssistantAccess::SETTINGS_PERMISSION;
    }

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return __('assistant::assistant.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('assistant::assistant.settings.title');
    }

    public function getTitle(): string
    {
        return __('assistant::assistant.settings.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('assistant::assistant.settings.sections.status'))
                ->description(__('assistant::assistant.settings.status-help'))
                ->schema([
                    TextEntry::make('status')
                        ->hiddenLabel()
                        ->badge()
                        ->state(fn (): string => $this->setting()->is_enabled
                            ? __('assistant::assistant.settings.on')
                            : __('assistant::assistant.settings.off'))
                        ->color(fn (): string => $this->setting()->is_enabled ? 'success' : 'gray'),

                    TextEntry::make('provider')
                        ->label(__('assistant::assistant.settings.provider'))
                        ->state(fn (): string => ProviderChain::isAvailable()
                            ? __('assistant::assistant.settings.provider-ready')
                            : __('assistant::assistant.settings.provider-missing')),

                    TextEntry::make('usage')
                        ->label(__('assistant::assistant.settings.usage'))
                        ->state(fn (): string => __('assistant::assistant.settings.usage-value', [
                            'used'   => number_format(app(AssistantService::class)->usedThisMonth($this->companyId())),
                            'budget' => number_format($this->setting()->monthlyBudget()),
                        ])),
                ]),

            Section::make(__('assistant::assistant.settings.sections.data'))
                ->description(__('assistant::assistant.settings.data-help'))
                ->schema([
                    TextEntry::make('data')
                        ->hiddenLabel()
                        ->state(function (): string {
                            $setting = $this->setting();

                            if (! $setting->data_tools_enabled) {
                                return __('assistant::assistant.settings.data-off');
                            }

                            return __('assistant::assistant.settings.data-on', [
                                'name' => $setting->dataToolsAgreedBy?->name ?? '—',
                                'date' => $setting->data_tools_agreed_at?->toFormattedDateString() ?? '—',
                            ]);
                        }),
                ]),

            Section::make(__('assistant::assistant.settings.sections.procedures'))
                ->description(__('assistant::assistant.settings.procedures-help'))
                ->visible(fn (): bool => ProcedureAnswers::enabledFor($this->companyId()))
                ->schema([
                    TextEntry::make('procedures')
                        ->hiddenLabel()
                        ->state(function (): string {
                            $setting = $this->setting();

                            if (! $setting->procedures_text_enabled) {
                                return __('assistant::assistant.settings.procedures-off');
                            }

                            return __('assistant::assistant.settings.data-on', [
                                'name' => $setting->proceduresTextAgreedBy?->name ?? '—',
                                'date' => $setting->procedures_text_agreed_at?->toFormattedDateString() ?? '—',
                            ]);
                        }),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('enable')
                ->label(__('assistant::assistant.settings.actions.enable'))
                ->icon('heroicon-o-power')
                ->color('success')
                ->visible(fn (): bool => ! $this->setting()->is_enabled)
                ->requiresConfirmation()
                ->modalDescription(__('assistant::assistant.settings.actions.enable-description'))
                ->action(fn () => $this->write(['is_enabled' => true, 'enabled_at' => now(), 'enabled_by_id' => auth()->id()])),

            Action::make('disable')
                ->label(__('assistant::assistant.settings.actions.disable'))
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->visible(fn (): bool => $this->setting()->is_enabled)
                ->requiresConfirmation()
                ->action(fn () => $this->write(['is_enabled' => false])),

            // AQ4 (user, 2026-12-10: "Yes, build it now"): the company's
            // figures leave DEKA only after this explicit agreement, recorded
            // with who agreed and when.
            Action::make('allowData')
                ->label(__('assistant::assistant.settings.actions.allow-data'))
                ->icon('heroicon-o-chart-bar')
                ->visible(fn (): bool => ! $this->setting()->data_tools_enabled)
                ->requiresConfirmation()
                ->modalHeading(__('assistant::assistant.settings.actions.allow-data'))
                ->modalDescription(__('assistant::assistant.settings.actions.allow-data-description'))
                ->action(fn () => $this->write([
                    'data_tools_enabled'      => true,
                    'data_tools_agreed_at'    => now(),
                    'data_tools_agreed_by_id' => auth()->id(),
                ])),

            Action::make('stopData')
                ->label(__('assistant::assistant.settings.actions.stop-data'))
                ->icon('heroicon-o-eye-slash')
                ->color('gray')
                ->visible(fn (): bool => $this->setting()->data_tools_enabled)
                ->requiresConfirmation()
                ->action(fn () => $this->write(['data_tools_enabled' => false])),

            // Its own agreement (2026-12-19): the one above promises counts
            // and totals, never names or notes; a procedure is the company's
            // own text. Given only by a Company Admin of this company, who
            // ticks the sentence; stored with who and when.
            Action::make('allowProcedures')
                ->label(__('assistant::assistant.settings.actions.allow-procedures'))
                ->icon('heroicon-o-book-open')
                ->visible(fn (): bool => ! $this->setting()->procedures_text_enabled
                    && ProcedureAnswers::enabledFor($this->companyId())
                    && AssistantAccess::mayAgreeToProcedureText(auth()->user(), $this->companyId()))
                ->modalHeading(__('assistant::assistant.settings.actions.allow-procedures'))
                ->schema([
                    Checkbox::make('agree')
                        ->label(__('assistant::assistant.settings.actions.agree-procedures'))
                        ->accepted(),
                ])
                ->action(function (): void {
                    // Repeated: hiding a button does not stop a direct call.
                    abort_unless(AssistantAccess::mayAgreeToProcedureText(auth()->user(), $this->companyId()), 403);

                    $this->write([
                        'procedures_text_enabled'      => true,
                        'procedures_text_agreed_at'    => now(),
                        'procedures_text_agreed_by_id' => auth()->id(),
                    ]);
                }),

            Action::make('stopProcedures')
                ->label(__('assistant::assistant.settings.actions.stop-procedures'))
                ->icon('heroicon-o-eye-slash')
                ->color('gray')
                ->visible(fn (): bool => $this->setting()->procedures_text_enabled)
                ->requiresConfirmation()
                ->action(fn () => $this->write(['procedures_text_enabled' => false])),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    protected function write(array $values): void
    {
        // Re-checked here: a Livewire action can be called directly.
        abort_unless(static::canAccess(), 403);

        try {
            $this->setting()->forceFill($values)->save();
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title(collect($exception->errors())->flatten()->first() ?? $exception->getMessage())
                ->send();

            return;
        }

        Notification::make()->success()->title(__('assistant::assistant.settings.saved'))->send();

        // Reload so the top-bar button appears or disappears at once.
        $this->redirect(static::getUrl());
    }

    protected function companyId(): int
    {
        return (int) AssistantAccess::currentCompanyId();
    }

    protected function setting(): CompanySetting
    {
        return CompanySetting::forCompany($this->companyId());
    }
}
