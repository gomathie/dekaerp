<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Systems365\CustomerMessage\Enums\Channel;
use Systems365\CustomerMessage\Enums\RecipientStatus;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Models\Recipient;

/**
 * Who got the message, read-only. Rows are written only by MessageSender.
 */
class RecipientsRelationManager extends RelationManager
{
    protected static string $relationship = 'recipients';

    public const LANG = 'customer-messages::messages.recipients';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(self::LANG.'.title');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Message && $ownerRecord->recipients()->exists();
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('partner'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('partner.name')
                    ->label(__(self::LANG.'.customer'))
                    ->placeholder(__(self::LANG.'.deleted-customer')),
                TextColumn::make('channel')
                    ->label(__(self::LANG.'.channel'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('address')
                    ->label(__(self::LANG.'.address'))
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__(self::LANG.'.status'))
                    ->badge()
                    ->description(fn (Recipient $record): ?string => $record->reason
                        ? __('customer-messages::enums.reason.'.$record->reason)
                        : null),
                TextColumn::make('sent_at')
                    ->label(__(self::LANG.'.sent-at'))
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__(self::LANG.'.status'))
                    ->options(RecipientStatus::class),
                SelectFilter::make('channel')
                    ->label(__(self::LANG.'.channel'))
                    ->options(Channel::class),
            ]);
    }
}
