<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\BaggerLine;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\BaggerRegister;

/**
 * The shift's bagger register (plan 13 GF-4). Every save goes through
 * BaggerRegister, which keeps the shift's total equal to its lines.
 */
class BaggerLinesRelationManager extends RelationManager
{
    protected static string $relationship = 'baggerLines';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/shift.register';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(static::$lang.'.title');
    }

    /** Only where the company uses the register (plan 13 GF-1). */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Shift
            && CompanySetting::forCompany((int) $ownerRecord->company_id)->uses('bagger_register')
            && (auth()->user()?->can('view', $ownerRecord) ?? false);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('bagger_id')
                ->label(__(static::$lang.'.fields.bagger'))
                ->options(fn (): array => Bagger::withoutGlobalScopes()
                    ->where('company_id', $this->getOwnerRecord()->company_id)
                    ->whereNull('deleted_at')
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->required()
                ->disabledOn('edit'),
            TextInput::make('assigned')
                ->label(__(static::$lang.'.fields.assigned'))
                ->integer()
                ->minValue(1)
                ->required(),
            TextInput::make('unused_returned')
                ->label(__(static::$lang.'.fields.unused-returned'))
                ->integer()
                ->minValue(0)
                ->default(0),
            TextInput::make('exchanged')
                ->label(__(static::$lang.'.fields.exchanged'))
                ->helperText(__(static::$lang.'.fields.exchanged-help'))
                ->integer()
                ->minValue(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description(fn (): ?string => app(BaggerRegister::class)->exchangesExceedWaste($this->getOwnerRecord())
                ? __(static::$lang.'.exchanges-warning')
                : null)
            ->columns([
                TextColumn::make('bagger.name')->label(__(static::$lang.'.fields.bagger')),
                TextColumn::make('assigned')->label(__(static::$lang.'.fields.assigned'))->numeric(),
                TextColumn::make('unused_returned')->label(__(static::$lang.'.fields.unused-returned'))->numeric(),
                TextColumn::make('finished')->label(__(static::$lang.'.fields.finished'))->numeric()->weight('bold'),
                TextColumn::make('exchanged')->label(__(static::$lang.'.fields.exchanged'))->numeric()->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__(static::$lang.'.actions.add'))
                    ->visible(fn (): bool => $this->mayChange())
                    ->using(function (array $data, Action $action): BaggerLine {
                        return $this->write($action, fn (): BaggerLine => app(BaggerRegister::class)->saveLine(
                            $this->getOwnerRecord(),
                            $data['bagger_id'],
                            $data['assigned'],
                            $data['unused_returned'] ?? 0,
                            $data['exchanged'] ?? null,
                        ));
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (): bool => $this->mayChange())
                    ->using(function (BaggerLine $record, array $data, Action $action): BaggerLine {
                        return $this->write($action, fn (): BaggerLine => app(BaggerRegister::class)->saveLine(
                            $this->getOwnerRecord(),
                            $record->bagger_id,
                            $data['assigned'],
                            $data['unused_returned'] ?? 0,
                            $data['exchanged'] ?? null,
                        ));
                    }),
                DeleteAction::make()
                    ->visible(fn (): bool => $this->mayChange())
                    ->using(function (BaggerLine $record, Action $action): bool {
                        $this->write($action, function () use ($record): BaggerLine {
                            app(BaggerRegister::class)->removeLine($this->getOwnerRecord(), $record->bagger_id);

                            return $record;
                        });

                        return true;
                    }),
            ]);
    }

    protected function mayChange(): bool
    {
        $shift = $this->getOwnerRecord();

        return $shift->state === ShiftState::DRAFT
            && (auth()->user()?->can('update', $shift) ?? false);
    }

    protected function write(Action $action, \Closure $write): BaggerLine
    {
        try {
            return $write();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            $action->halt();

            throw $exception;
        }
    }
}
