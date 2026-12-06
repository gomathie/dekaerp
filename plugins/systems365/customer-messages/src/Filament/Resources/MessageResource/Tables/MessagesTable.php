<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Systems365\CustomerMessage\Enums\MessageStatus;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Schemas\MessageInfolist;
use Systems365\CustomerMessage\Models\Message;

class MessagesTable
{
    public const LANG = 'customer-messages::messages.table';

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__(self::LANG.'.title'))
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('channels')
                    ->label(__(self::LANG.'.channels'))
                    ->state(fn (Message $record): string => MessageInfolist::channels($record)),
                TextColumn::make('audience')
                    ->label(__(self::LANG.'.audience'))
                    ->state(fn (Message $record): string => MessageInfolist::audience($record)),
                TextColumn::make('send_at')
                    ->label(__(self::LANG.'.when'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__(self::LANG.'.status'))
                    ->badge()
                    ->description(fn (Message $record): ?string => $record->status === MessageStatus::Sent
                        ? __(self::LANG.'.sent-summary', ['sent' => $record->sent_count, 'failed' => $record->failed_count])
                        : null),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__(self::LANG.'.status'))
                    ->options(MessageStatus::class),
            ])
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->tooltip(__(self::LANG.'.actions.view')),
                EditAction::make()
                    ->iconButton()
                    ->tooltip(__(self::LANG.'.actions.edit')),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip(__(self::LANG.'.actions.delete')),
            ])
            ->emptyStateIcon('icon-customer-messages')
            ->emptyStateHeading(__(self::LANG.'.empty.heading'))
            ->emptyStateDescription(__(self::LANG.'.empty.description'));
    }
}
