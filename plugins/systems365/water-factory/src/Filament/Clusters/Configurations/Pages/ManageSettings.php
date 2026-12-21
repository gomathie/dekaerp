<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\Configurations;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Services\CompanyProvisioner;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\SettingsService;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Water factory switch of the current company.
 *
 * Reachable while the workspace is off, but only with the company grant
 * and page_water_factory_manage_settings. canAccess() written here replaces
 * HasPageShield's, so the permission is checked explicitly.
 */
class ManageSettings extends Page
{
    use ChecksPagePermission;
    use HasPageShield;

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent(WaterFactoryAccess::PLUGIN) && static::hasPagePermission();
    }

    protected static ?string $cluster = Configurations::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'settings';

    protected static string $lang = 'water-factory::filament/clusters/configurations/pages/manage-settings';

    protected static function getPagePermission(): ?string
    {
        return 'page_water_factory_manage_settings';
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    public function getSubheading(): ?string
    {
        $company = $this->company();

        return $company
            ? __(static::$lang.'.subheading', ['company' => $company->name])
            : __(static::$lang.'.no-company');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__(static::$lang.'.sections.status'))
                ->compact()
                ->schema([
                    TextEntry::make('status')
                        ->hiddenLabel()
                        ->state(fn (): string => $this->setting()?->is_enabled
                            ? __(static::$lang.'.status.enabled')
                            : __(static::$lang.'.status.disabled'))
                        ->badge()
                        ->color(fn (): string => $this->setting()?->is_enabled ? 'success' : 'gray'),
                    TextEntry::make('lot_prefix')
                        ->label(__(static::$lang.'.fields.lot-prefix'))
                        ->state(fn (): string => $this->setting()?->lot_prefix ?: 'WF'),
                    TextEntry::make('shift_names')
                        ->label(__(static::$lang.'.fields.shift-names'))
                        ->state(fn (): string => implode(', ', $this->setting()?->shiftNames() ?? CompanySetting::DEFAULT_SHIFTS)),
                    TextEntry::make('checklist_items')
                        ->label(__(static::$lang.'.fields.checklist'))
                        ->state(fn (): string => implode(', ', $this->setting()?->checklistItems() ?? CompanySetting::DEFAULT_CHECKLIST)),
                ]),
            Section::make(__(static::$lang.'.flow.section'))
                ->description(__(static::$lang.'.flow.description'))
                ->compact()
                ->columns(2)
                ->schema([
                    TextEntry::make('preset')
                        ->label(__(static::$lang.'.flow.preset'))
                        ->state(fn (): string => __(static::$lang.'.flow.presets.'.($this->setting()?->preset() ?? 'custom')))
                        ->columnSpanFull(),
                    ...array_map(
                        fn (string $part): TextEntry => TextEntry::make('part_'.$part)
                            ->label(__(static::$lang.'.flow.parts.'.$part))
                            ->state(fn (): string => $this->setting()?->uses($part)
                                ? __(static::$lang.'.flow.on')
                                : __(static::$lang.'.flow.off'))
                            ->badge()
                            ->color(fn (): string => $this->setting()?->uses($part) ? 'success' : 'gray'),
                        CompanySetting::PARTS,
                    ),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('defaults')
                ->label(__(static::$lang.'.actions.defaults.label'))
                ->icon('heroicon-o-adjustments-horizontal')
                ->visible(fn (): bool => $this->company() !== null)
                ->schema([
                    TextInput::make('lot_prefix')
                        ->label(__(static::$lang.'.fields.lot-prefix'))
                        ->default(fn (): string => $this->setting()?->lot_prefix ?: 'WF')
                        ->required()
                        ->maxLength(20),
                    TagsInput::make('shift_names')
                        ->label(__(static::$lang.'.fields.shift-names'))
                        ->default(fn (): array => $this->setting()?->shiftNames() ?? CompanySetting::DEFAULT_SHIFTS)
                        ->required(),
                    TagsInput::make('checklist_items')
                        ->label(__(static::$lang.'.fields.checklist'))
                        ->default(fn (): array => $this->setting()?->checklistItems() ?? CompanySetting::DEFAULT_CHECKLIST)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    abort_unless(static::canAccess(), 403);

                    try {
                        app(SettingsService::class)->save($this->company(), $data);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.defaults.notification'))
                        ->send();
                }),

            Action::make('preset')
                ->label(__(static::$lang.'.flow.actions.preset.label'))
                ->icon('heroicon-o-squares-2x2')
                ->visible(fn (): bool => $this->company() !== null)
                ->modalHeading(__(static::$lang.'.flow.actions.preset.heading'))
                ->modalDescription(__(static::$lang.'.flow.actions.preset.description'))
                ->schema([
                    Radio::make('preset')
                        ->hiddenLabel()
                        ->options(collect(array_keys(CompanySetting::PRESETS))
                            ->mapWithKeys(fn (string $name): array => [$name => __(static::$lang.'.flow.presets.'.$name)])
                            ->all())
                        ->descriptions(collect(array_keys(CompanySetting::PRESETS))
                            ->mapWithKeys(fn (string $name): array => [$name => __(static::$lang.'.flow.preset-descriptions.'.$name)])
                            ->all())
                        ->default(fn (): ?string => $this->setting()?->preset())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    abort_unless(static::canAccess(), 403);

                    $this->runFlowChange(
                        fn () => app(FlowSetup::class)->applyPreset($this->company(), (string) $data['preset']),
                        __(static::$lang.'.flow.actions.preset.notification'),
                    );
                }),

            Action::make('parts')
                ->label(__(static::$lang.'.flow.actions.parts.label'))
                ->icon('heroicon-o-adjustments-vertical')
                ->visible(fn (): bool => $this->company() !== null)
                ->schema(array_map(
                    fn (string $part): Toggle => Toggle::make($part)
                        ->label(__(static::$lang.'.flow.parts.'.$part))
                        ->default(fn (): bool => (bool) $this->setting()?->uses($part)),
                    CompanySetting::PARTS,
                ))
                ->action(function (array $data): void {
                    abort_unless(static::canAccess(), 403);

                    $this->runFlowChange(
                        fn () => app(FlowSetup::class)->apply(
                            $this->company(),
                            array_intersect_key($data, array_flip(CompanySetting::PARTS)),
                        ),
                        __(static::$lang.'.flow.actions.parts.notification'),
                    );
                }),

            Action::make('enable')
                ->label(__(static::$lang.'.actions.enable.label'))
                ->icon('heroicon-o-power')
                ->color('success')
                ->visible(fn (): bool => $this->company() !== null && ! $this->setting()?->is_enabled)
                ->requiresConfirmation()
                ->modalHeading(__(static::$lang.'.actions.enable.heading'))
                ->modalDescription(__(static::$lang.'.actions.enable.description'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

                    try {
                        app(CompanyProvisioner::class)->enable($this->company());
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.enable.notification'))
                        ->send();
                }),

            Action::make('disable')
                ->label(__(static::$lang.'.actions.disable.label'))
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->visible(fn (): bool => (bool) $this->setting()?->is_enabled)
                ->requiresConfirmation()
                ->modalHeading(__(static::$lang.'.actions.disable.heading'))
                ->modalDescription(__(static::$lang.'.actions.disable.description'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

                    app(CompanyProvisioner::class)->disable($this->company());

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.disable.notification'))
                        ->send();
                }),
        ];
    }

    /** One way to show a refusal from FlowSetup, for both flow actions. */
    protected function runFlowChange(\Closure $change, string $success): void
    {
        try {
            $change();
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title(collect($exception->errors())->flatten()->first())
                ->send();

            return;
        }

        Notification::make()->success()->title($success)->send();
    }

    protected function company(): ?Company
    {
        return app(CompanyContext::class)->currentCompany();
    }

    protected function setting(): ?CompanySetting
    {
        $company = $this->company();

        return $company ? CompanySetting::forCompany($company->id) : null;
    }
}
