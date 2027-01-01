<?php

namespace Systems365\Support\Filament\Resources;

use Filament\Clusters\Cluster;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Resources\LetterResource\Pages\CreateLetter;
use Systems365\Support\Filament\Resources\LetterResource\Pages\EditLetter;
use Systems365\Support\Filament\Resources\LetterResource\Pages\ListLetters;
use Systems365\Support\Filament\Resources\LetterResource\Pages\ViewLetter;
use Systems365\Support\Filament\Resources\LetterResource\Schemas\LetterForm;
use Systems365\Support\Filament\Resources\LetterResource\Schemas\LetterInfolist;
use Systems365\Support\Filament\Resources\LetterResource\Tables\LettersTable;
use Systems365\Support\Models\Letter;
use Systems365\Support\Policies\LetterPolicy;

/**
 * Settings › Letters (HiTrace, user 2026-12-22): letterheads and official
 * documents typed in DEKA. Administrative documents, so they sit with the
 * company settings and open only to LetterPolicy (Company Admin and up, or
 * a role given the letter permissions).
 */
class LetterResource extends Resource
{
    protected static ?string $cluster = Settings::class;

    protected static ?string $model = Letter::class;

    // Negative: "Company and users" leads the Settings list; after Sequences.
    protected static ?int $navigationSort = -84;

    protected static ?string $recordTitleAttribute = 'subject';

    /** @var class-string|null Set only by placeIn(). */
    protected static ?string $placedIn = null;

    public static function getModelLabel(): string
    {
        return __('support::letters.model-label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support::letters.plural-model-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('support::letters.navigation');
    }

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        if (static::$placedIn !== null) {
            return null;
        }

        return __('support::filament/clusters/settings/pages/settings.groups.company-and-users');
    }

    /**
     * Letters live under Procedures when that module is installed (owner,
     * 2026-12-26: "I want it as part of procedures"). Support must not name
     * Procedures, so the Procedures plugin places the resource from its own
     * register(), before the panel builds routes. Installation is global, so
     * this is never a per-company decision (routes are cached once). Without
     * Procedures the letters stay in Settings, so no company loses them.
     * Who may open them is unchanged: LetterPolicy through getEloquentQuery().
     *
     * @param  class-string<Cluster>  $cluster
     */
    public static function placeIn(string $cluster): void
    {
        static::$placedIn = $cluster;
    }

    public static function getCluster(): ?string
    {
        return static::$placedIn ?? Settings::class;
    }

    public static function getNavigationSort(): ?int
    {
        return static::$placedIn !== null ? 2 : static::$navigationSort;
    }

    /**
     * Letters are a company's own: read the current company's only, even in
     * "All companies" mode, so a list never mixes two clients' letterheads.
     */
    public static function getEloquentQuery(): Builder
    {
        $companyId = current_company_id();
        $user = auth()->user();
        $policy = app(LetterPolicy::class);
        $agreements = LetterType::agreementValues();

        // Agreements and legal are gated apart (2026-12-24): rows of a kind
        // the person may not list never reach the table, a record page or a
        // record action, so a direct URL answers not found.
        $mayLetters = $user instanceof User && $policy->mayListKind($user, $companyId, false);
        $mayAgreements = $user instanceof User && $policy->mayListKind($user, $companyId, true);

        return parent::getEloquentQuery()
            ->withoutGlobalScopes()
            ->when($companyId === null || (! $mayLetters && ! $mayAgreements), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($companyId !== null, fn (Builder $query) => $query->where('company_id', $companyId))
            ->when(! $mayAgreements, fn (Builder $query) => $query->whereNotIn('type', $agreements))
            ->when(! $mayLetters, fn (Builder $query) => $query->whereIn('type', $agreements));
    }

    public static function form(Schema $schema): Schema
    {
        return LetterForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LetterInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LettersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListLetters::route('/'),
            'create' => CreateLetter::route('/create'),
            'view'   => ViewLetter::route('/{record}'),
            'edit'   => EditLetter::route('/{record}/edit'),
        ];
    }
}
