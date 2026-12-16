<?php

namespace Systems365\Support\Filament\Clusters\Settings\Pages;

use BackedEnum;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Clusters\Settings\Support\CompanyIntegrations;
use Systems365\Support\Filament\Clusters\Settings\Support\IntegrationSchemaRegistry;
use Systems365\Support\Services\PlatformIntegrations;

/**
 * DEKA-wide connections to outside services, for an active Super Admin
 * only (owner, 2026-12-16). Each module adds its own section through
 * IntegrationSchemaRegistry slot `sections`, and saves through
 * PlatformIntegrations, which repeats the Super Admin check.
 *
 * Below them, one section per outside service that client companies have
 * connected, listing the companies using it (owner, 2026-12-16: "the
 * integrations name, and companies using them"). Read-only, from
 * CompanyIntegrations; that list spans every company, which is why it lives
 * here and not on a page a Company Admin can open.
 *
 * Deliberately not a Shield page: no role, however broad, should reach a
 * key that serves every client company. Same shape as ManageApiTokens.
 */
class Integrations extends Page
{
    protected const LANG = 'support::filament/clusters/integrations';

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
        return __(self::LANG.'.group');
    }

    public static function getNavigationLabel(): string
    {
        return __(self::LANG.'.title');
    }

    public function getTitle(): string
    {
        return __(self::LANG.'.title');
    }

    public function getSubheading(): ?string
    {
        return __(self::LANG.'.subheading');
    }

    public function content(Schema $schema): Schema
    {
        $sections = IntegrationSchemaRegistry::renderInfolist('sections');

        if ($sections === []) {
            $sections = [
                Section::make()->schema([
                    TextEntry::make('none')
                        ->hiddenLabel()
                        ->state(__(self::LANG.'.none')),
                ]),
            ];
        }

        return $schema->components([...$sections, ...$this->companySections()]);
    }

    /**
     * One section per service, a service with a failing company first.
     *
     * @return list<Section>
     */
    protected function companySections(): array
    {
        $services = CompanyIntegrations::rows()
            ->groupBy('service')
            ->sortBy([
                fn (Collection $a, Collection $b): int => (int) $b->contains('status', CompanyIntegrations::FAILING) <=> (int) $a->contains('status', CompanyIntegrations::FAILING),
                fn (Collection $a, Collection $b): int => strcasecmp($a->first()['service_label'], $b->first()['service_label']),
            ]);

        if ($services->isEmpty()) {
            return [
                Section::make(__(self::LANG.'.companies.title'))
                    ->schema([
                        TextEntry::make('companies_none')
                            ->hiddenLabel()
                            ->state(__(self::LANG.'.companies.empty')),
                    ]),
            ];
        }

        $sections = $services
            ->map(fn (Collection $rows, string $service): Section => Section::make($rows->first()['service_label'])
                ->description(__(self::LANG.'.companies.changed-in', ['place' => $rows->first()['set_where']]))
                ->afterHeader([
                    TextEntry::make("count_{$service}")
                        ->hiddenLabel()
                        ->badge()
                        ->color($rows->contains('status', CompanyIntegrations::FAILING) ? 'danger' : 'gray')
                        ->state(trans_choice(self::LANG.'.companies.count', $rows->count(), ['count' => $rows->count()])),
                ])
                ->collapsible()
                ->schema([
                    RepeatableEntry::make("companies_{$service}")
                        ->hiddenLabel()
                        ->state($rows->values()->all())
                        ->table([
                            TableColumn::make(__(self::LANG.'.companies.columns.company')),
                            TableColumn::make(__(self::LANG.'.companies.columns.provider')),
                            TableColumn::make(__(self::LANG.'.companies.columns.status')),
                            TableColumn::make(__(self::LANG.'.companies.columns.checked')),
                        ])
                        ->schema([
                            TextEntry::make('company')->weight('medium'),
                            TextEntry::make('provider')->placeholder('—'),
                            TextEntry::make('status')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => __(self::LANG.'.companies.statuses.'.$state))
                                ->color(fn (string $state): string => match ($state) {
                                    CompanyIntegrations::WORKING => 'success',
                                    CompanyIntegrations::FAILING => 'danger',
                                    CompanyIntegrations::WAITING => 'warning',
                                    default                      => 'gray',
                                }),
                            TextEntry::make('checked_at')->since()->placeholder('—'),
                        ]),
                ]))
            ->values()
            ->all();

        return [
            Section::make(__(self::LANG.'.companies.title'))
                ->description(__(self::LANG.'.companies.description'))
                ->schema($sections),
        ];
    }
}
