<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Services\StarterCatalog;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Creates the starter catalogue once. canAccess() replaces HasPageShield's,
 * so the page permission is checked explicitly.
 */
class Setup extends Page
{
    use ChecksPagePermission;
    use HasPageShield;

    public static function canAccess(): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && static::hasPagePermission();
    }

    protected static ?string $cluster = WaterFactory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'setup';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/pages/setup';

    protected static function getPagePermission(): ?string
    {
        return 'page_water_factory_setup';
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__(static::$lang.'.sections.products'))
                ->description(__(static::$lang.'.sections.products-description'))
                ->schema([
                    TextEntry::make('sachet')
                        ->label(__(static::$lang.'.products.sachet'))
                        ->state(StarterCatalog::SACHET),
                    TextEntry::make('film')
                        ->label(__(static::$lang.'.products.film'))
                        ->state(StarterCatalog::FILM),
                    TextEntry::make('packing')
                        ->label(__(static::$lang.'.products.packing'))
                        ->state(StarterCatalog::PACKING),
                    TextEntry::make('label')
                        ->label(__(static::$lang.'.products.label'))
                        ->state(StarterCatalog::LABEL),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__(static::$lang.'.actions.create.label'))
                ->icon('heroicon-o-plus')
                ->requiresConfirmation()
                ->modalHeading(__(static::$lang.'.actions.create.heading'))
                ->modalDescription(__(static::$lang.'.actions.create.description'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

                    $company = $this->company();

                    if (! $company) {
                        return;
                    }

                    try {
                        app(StarterCatalog::class)->ensure($company);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.create.notification'))
                        ->send();
                }),
        ];
    }

    protected function company(): ?Company
    {
        return app(CompanyContext::class)->currentCompany();
    }
}
