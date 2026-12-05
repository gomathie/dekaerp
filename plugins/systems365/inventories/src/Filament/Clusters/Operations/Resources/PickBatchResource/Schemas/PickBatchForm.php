<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType as OperationTypeKind;
use Systems365\Inventory\Models\PickBatchOperation;
use Systems365\Support\Filament\CompanyMembers;

class PickBatchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('inventories::filament/clusters/operations/resources/pick-batch.form.sections.general'))
                    ->schema([
                        Select::make('warehouse_id')
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.warehouse'))
                            ->relationship('warehouse', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live(),
                        Select::make('user_id')
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.picker'))
                            ->options(fn (): array => CompanyMembers::options())
                            ->searchable(),
                        DateTimePicker::make('scheduled_at')
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.scheduled-at')),
                        Textarea::make('note')
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.note'))
                            ->columnSpanFull(),
                        Select::make('operations')
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.deliveries'))
                            ->relationship(
                                name: 'operations',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query, Get $get, ?Model $record): Builder => static::eligible($query, $get('warehouse_id'), $record),
                            )
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * Ready outgoing deliveries of this warehouse that are not already in
     * another open batch. The membership hook checks the same rule again.
     */
    public static function eligible(Builder $query, mixed $warehouseId, ?Model $record): Builder
    {
        if (! $warehouseId) {
            return $query->whereKey([]);
        }

        $taken = PickBatchOperation::query()
            ->whereNotNull('open_operation_id')
            ->when($record?->getKey(), fn (Builder $memberships, int $id): Builder => $memberships->where('pick_batch_id', '!=', $id))
            ->select('operation_id');

        return $query
            ->where('state', OperationState::ASSIGNED)
            ->whereHas('operationType', fn (Builder $type): Builder => $type
                ->where('type', OperationTypeKind::OUTGOING)
                ->where('warehouse_id', $warehouseId))
            ->whereNotIn('id', $taken);
    }
}
