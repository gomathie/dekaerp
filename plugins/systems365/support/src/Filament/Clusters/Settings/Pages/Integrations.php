<?php

namespace Systems365\Support\Filament\Clusters\Settings\Pages;

use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Clusters\Settings\Support\IntegrationSchemaRegistry;
use Systems365\Support\Services\PlatformIntegrations;

/**
 * DEKA-wide connections to outside services, for an active Super Admin
 * only (owner, 2026-12-16). Each module adds its own section through
 * IntegrationSchemaRegistry slot `sections`, and saves through
 * PlatformIntegrations, which repeats the Super Admin check.
 *
 * Deliberately not a Shield page: no role, however broad, should reach a
 * key that serves every client company. Same shape as ManageApiTokens.
 */
class Integrations extends Page
{
    protected static ?string $cluster = Settings::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static ?string $slug = 'integrations';

    protected static ?int $navigationSort = 20;

    public static function canAccess(): bool
    {
        return PlatformIntegrations::mayManage(Auth::user());
    }

    public static function getNavigationGroup(): string
    {
        return __('support::filament/clusters/integrations.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('support::filament/clusters/integrations.title');
    }

    public function getTitle(): string
    {
        return __('support::filament/clusters/integrations.title');
    }

    public function getSubheading(): ?string
    {
        return __('support::filament/clusters/integrations.subheading');
    }

    public function content(Schema $schema): Schema
    {
        $sections = IntegrationSchemaRegistry::renderInfolist('sections');

        if ($sections === []) {
            $sections = [
                Section::make()->schema([
                    TextEntry::make('none')
                        ->hiddenLabel()
                        ->state(__('support::filament/clusters/integrations.none')),
                ]),
            ];
        }

        return $schema->components($sections);
    }
}
