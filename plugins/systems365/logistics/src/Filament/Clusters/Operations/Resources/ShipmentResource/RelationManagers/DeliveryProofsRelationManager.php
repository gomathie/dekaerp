<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Models\DeliveryProof;
use Systems365\Logistics\Support\CompanyStorage;

class DeliveryProofsRelationManager extends RelationManager
{
    protected static string $relationship = 'deliveryProofs';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Auth::user()?->can('view', $ownerRecord) ?? false;
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('logistics::delivery.relation-manager.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('stop:id,sequence'))
            ->columns([
                TextColumn::make('recipient_name')
                    ->label(__('logistics::delivery.relation-manager.columns.recipient'))
                    ->searchable(),
                TextColumn::make('received_at')
                    ->label(__('logistics::delivery.relation-manager.columns.received-at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('stop.sequence')
                    ->label(__('logistics::delivery.relation-manager.columns.stop'))
                    ->formatStateUsing(fn ($state): string => '#'.$state)
                    ->placeholder('-'),
                TextColumn::make('captured_via')
                    ->label(__('logistics::delivery.relation-manager.columns.captured-via'))
                    ->badge(),
                IconColumn::make('photo_path')
                    ->label(__('logistics::delivery.relation-manager.columns.photo'))
                    ->boolean()
                    ->url(fn (DeliveryProof $record): ?string => static::fileUrl($record, 'photo_path'))
                    ->openUrlInNewTab(),
                IconColumn::make('signature_path')
                    ->label(__('logistics::delivery.relation-manager.columns.signature'))
                    ->boolean()
                    ->url(fn (DeliveryProof $record): ?string => static::fileUrl($record, 'signature_path'))
                    ->openUrlInNewTab(),
            ])
            ->defaultSort('received_at', 'desc');
    }

    protected static function fileUrl(DeliveryProof $proof, string $attribute): ?string
    {
        $path = $proof->getAttribute($attribute);

        if (blank($path)) {
            return null;
        }

        return CompanyStorage::url((int) $proof->company_id, (string) $path);
    }

    /**
     * The object key a stored proof lives at under the tenant-s3 driver.
     *
     * Public so tests can assert the round trip - store, build the URL, fetch -
     * against the same key the UI produces. A test that hand-builds this string
     * would still pass if this method and the storage path drifted apart, which
     * is the failure that matters: the file exists, the link points elsewhere,
     * and nobody notices until a customer asks for proof of delivery.
     */
    public static function objectKey(DeliveryProof $proof, string $path): string
    {
        return CompanyStorage::objectKey((int) $proof->company_id, $path);
    }
}
