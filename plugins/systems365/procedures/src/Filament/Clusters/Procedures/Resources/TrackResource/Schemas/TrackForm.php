<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Services\Training;
use Systems365\Procedure\Support\ProceduresAccess;

/**
 * A track's form (plan 12 Task 8): name, its procedures in order, and who
 * it is for. Every list offers only the track's own company (published
 * procedures, roles held there, active members); Training::save() checks
 * each id again, so a forged option is refused, never saved.
 */
class TrackForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')
                    ->label(__('procedures::training.form.name'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label(__('procedures::training.form.description'))
                    ->rows(2)
                    ->maxLength(2000),
            ]),
            Section::make(__('procedures::training.form.procedures'))
                ->description(__('procedures::training.form.procedures-help'))
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->addActionLabel(__('procedures::training.form.add-procedure'))
                        ->schema([
                            Select::make('procedure_id')
                                ->label(__('procedures::training.form.procedure'))
                                ->options(fn (?Track $record): array => static::procedureOptions($record))
                                ->searchable()
                                ->required()
                                ->distinct(),
                        ])
                        ->reorderable()
                        ->defaultItems(0)
                        ->maxItems(Training::MAX_PROCEDURES),
                ]),
            Section::make()->schema([
                Select::make('role_ids')
                    ->label(__('procedures::training.form.roles'))
                    ->helperText(__('procedures::training.form.roles-help'))
                    ->multiple()
                    ->options(fn (?Track $record): array => app(Training::class)->roleOptions(static::companyId($record))),
                Select::make('user_ids')
                    ->label(__('procedures::training.form.users'))
                    ->multiple()
                    ->searchable()
                    ->options(fn (?Track $record): array => app(Training::class)->memberOptions(static::companyId($record))),
            ]),
        ]);
    }

    /**
     * Published procedures of the company, plus any already on this track
     * (an archived one stays listed so the track can still be saved;
     * Training::save() applies the same rule).
     *
     * @return array<int, string>
     */
    protected static function procedureOptions(?Track $record): array
    {
        $onTrack = $record?->exists ? app(Training::class)->itemIds($record) : [];

        return Procedure::withoutGlobalScopes()
            ->where('company_id', static::companyId($record))
            ->where(fn ($query) => $query
                ->where('state', ProcedureState::PUBLISHED->value)
                ->when($onTrack !== [], fn ($inner) => $inner->orWhereIn('id', $onTrack)))
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }

    protected static function companyId(?Track $record): int
    {
        return (int) ($record?->company_id ?? ProceduresAccess::currentCompanyId());
    }
}
