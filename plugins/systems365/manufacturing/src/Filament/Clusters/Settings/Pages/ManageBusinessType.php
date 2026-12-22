<?php

namespace Systems365\Manufacturing\Filament\Clusters\Settings\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Manufacturing\Filament\Clusters\PluginSettings;
use Systems365\Manufacturing\Services\BusinessTypeChoice;
use Systems365\Manufacturing\Support\BusinessTypes;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

/**
 * "What does your company make?" (plan 13 GF-13, D-GF-17). canAccess()
 * replaces HasPageShield's, so the page permission is checked explicitly.
 */
class ManageBusinessType extends Page
{
    use ChecksPagePermission;
    use HasPageShield;

    protected static ?string $cluster = PluginSettings::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'business-type';

    protected static string $lang = 'manufacturing::filament/clusters/settings/pages/manage-business-type';

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('manufacturing') && static::hasPagePermission();
    }

    protected static function getPagePermission(): ?string
    {
        return BusinessTypeChoice::PERMISSION;
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__(static::$lang.'.question'))
                ->description(__(static::$lang.'.description'))
                ->schema([
                    TextEntry::make('current')
                        ->label(__(static::$lang.'.current'))
                        ->state(fn (): string => BusinessTypes::options()[$this->currentType()] ?? ''),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('choose')
                ->label(__(static::$lang.'.actions.choose.label'))
                ->icon('heroicon-o-pencil-square')
                ->visible(fn (): bool => $this->company() !== null)
                ->fillForm(fn (): array => ['business_type' => $this->currentType()])
                ->schema([
                    Radio::make('business_type')
                        ->label(__(static::$lang.'.question'))
                        ->options(fn (): array => BusinessTypes::options())
                        ->disableOptionWhen(fn (string $value): bool => ! BusinessTypes::isAvailable($value, (int) $this->company()?->id))
                        ->helperText(__(static::$lang.'.actions.choose.helper'))
                        ->required(),
                ])
                ->action(function (array $data): void {
                    abort_unless(static::canAccess(), 403);

                    try {
                        app(BusinessTypeChoice::class)->choose($this->company(), (string) $data['business_type']);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.choose.notification'))
                        ->send();
                }),
        ];
    }

    protected function currentType(): string
    {
        $company = $this->company();

        return $company ? BusinessTypes::currentFor($company->id) : BusinessTypes::OTHER;
    }

    protected function company(): ?Company
    {
        return app(CompanyContext::class)->currentCompany();
    }
}
