<?php

namespace Systems365\Assistant\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Assistant\Models\CompanySetting;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Models\PlatformSetting;
use Systems365\Assistant\Services\ProviderChain;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;

/**
 * Ask DEKA across every company, for an active Super Admin only (plan §4):
 * use this month, each company's budget, and the platform pause.
 *
 * Reads past the company scope on purpose: this page answers "which company
 * uses how much", and the switcher's selected company must not hide the
 * rest. Nothing here shows a question or an answer, only counts.
 */
class Usage extends Page implements HasTable
{
    use ChecksPagePermission;
    use HasPageShield;
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?string $slug = 'assistant/usage';

    protected static ?string $cluster = Settings::class;

    protected static ?int $navigationSort = 41;

    protected string $view = 'assistant::filament.pages.usage';

    /**
     * Replaces HasPageShield's canAccess(), so the page permission is checked
     * here too (see ChecksPagePermission).
     */
    public static function canAccess(): bool
    {
        return AssistantAccess::isPlatformAdmin(auth()->user()) && static::hasPagePermission();
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_assistant_usage';
    }

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return __('assistant::assistant.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('assistant::assistant.usage.title');
    }

    public function getTitle(): string
    {
        return __('assistant::assistant.usage.title');
    }

    /**
     * @return array<int, string>
     */
    public function summaryLines(): array
    {
        $providers = array_keys(ProviderChain::configured());

        return [
            PlatformSetting::isPaused()
                ? __('assistant::assistant.usage.paused')
                : __('assistant::assistant.usage.running'),
            $providers === []
                ? __('assistant::assistant.settings.provider-missing')
                : __('assistant::assistant.usage.providers', ['providers' => implode(', ', $providers)]),
        ];
    }

    public function table(Table $table): Table
    {
        $monthStart = now()->startOfMonth();

        return $table
            ->query(fn (): Builder => CompanySetting::withoutGlobalScopes()
                ->with('company:id,name')
                ->select('assistant_company_settings.*')
                ->selectSub(
                    Message::withoutGlobalScopes()
                        ->selectRaw('COALESCE(SUM(input_tokens), 0) + COALESCE(SUM(output_tokens), 0)')
                        ->whereColumn('assistant_messages.company_id', 'assistant_company_settings.company_id')
                        ->where('assistant_messages.created_at', '>=', $monthStart),
                    'tokens_this_month',
                )
                ->selectSub(
                    Message::withoutGlobalScopes()
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('assistant_messages.company_id', 'assistant_company_settings.company_id')
                        ->where('assistant_messages.role', Message::ROLE_USER)
                        ->where('assistant_messages.created_at', '>=', $monthStart),
                    'questions_this_month',
                ))
            ->columns([
                TextColumn::make('company.name')
                    ->label(__('assistant::assistant.usage.columns.company')),
                IconColumn::make('is_enabled')
                    ->label(__('assistant::assistant.usage.columns.enabled'))
                    ->boolean(),
                IconColumn::make('data_tools_enabled')
                    ->label(__('assistant::assistant.usage.columns.figures'))
                    ->boolean(),
                TextColumn::make('questions_this_month')
                    ->label(__('assistant::assistant.usage.columns.questions'))
                    ->numeric(),
                TextColumn::make('tokens_this_month')
                    ->label(__('assistant::assistant.usage.columns.tokens'))
                    ->numeric(),
                TextColumn::make('budget')
                    ->label(__('assistant::assistant.usage.columns.budget'))
                    ->state(fn (CompanySetting $record): int => $record->monthlyBudget())
                    ->numeric(),
            ])
            ->recordActions([
                Action::make('budget')
                    ->label(__('assistant::assistant.usage.actions.budget'))
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->fillForm(fn (CompanySetting $record): array => ['monthly_token_budget' => $record->monthly_token_budget])
                    ->schema([
                        TextInput::make('monthly_token_budget')
                            ->label(__('assistant::assistant.usage.actions.budget-field'))
                            ->helperText(__('assistant::assistant.usage.actions.budget-help', ['default' => number_format((int) config('assistant.default_monthly_tokens'))]))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(1000000000),
                    ])
                    ->action(function (CompanySetting $record, array $data): void {
                        abort_unless(static::canAccess(), 403);

                        // A query update: the budget is the platform's
                        // setting, and the company's own read-only state must
                        // not stop the Super Admin from lowering it.
                        CompanySetting::withoutGlobalScopes()->whereKey($record->getKey())->update([
                            'monthly_token_budget' => filled($data['monthly_token_budget'] ?? null) ? (int) $data['monthly_token_budget'] : null,
                        ]);

                        Notification::make()->success()->title(__('assistant::assistant.settings.saved'))->send();
                    }),
            ])
            ->defaultSort('company_id')
            ->emptyStateHeading(__('assistant::assistant.usage.empty'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pause')
                ->label(__('assistant::assistant.usage.actions.pause'))
                ->icon('heroicon-o-pause')
                ->color('danger')
                ->visible(fn (): bool => ! PlatformSetting::isPaused())
                ->requiresConfirmation()
                ->modalDescription(__('assistant::assistant.usage.actions.pause-description'))
                ->action(fn () => $this->setPaused(true)),

            Action::make('resume')
                ->label(__('assistant::assistant.usage.actions.resume'))
                ->icon('heroicon-o-play')
                ->color('success')
                ->visible(fn (): bool => PlatformSetting::isPaused())
                ->requiresConfirmation()
                ->action(fn () => $this->setPaused(false)),
        ];
    }

    protected function setPaused(bool $paused): void
    {
        abort_unless(static::canAccess(), 403);

        $setting = PlatformSetting::current();
        $setting->forceFill([
            'is_paused'    => $paused,
            'paused_at'    => $paused ? now() : null,
            'paused_by_id' => $paused ? auth()->id() : null,
        ])->save();

        Notification::make()->success()->title(__('assistant::assistant.settings.saved'))->send();
    }
}
