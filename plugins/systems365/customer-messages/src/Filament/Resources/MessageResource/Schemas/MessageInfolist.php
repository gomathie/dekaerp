<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\CustomerMessage\Enums\MessageStatus;
use Systems365\CustomerMessage\Models\Message;

class MessageInfolist
{
    public const LANG = 'customer-messages::messages.view';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        Grid::make(['default' => 2, 'md' => 4])->schema([
                            TextEntry::make('status')
                                ->label(__(self::LANG.'.status'))
                                ->badge(),
                            TextEntry::make('channels')
                                ->label(__(self::LANG.'.channels'))
                                ->state(fn (Message $record): string => static::channels($record)),
                            TextEntry::make('audience')
                                ->label(__(self::LANG.'.audience'))
                                ->state(fn (Message $record): string => static::audience($record)),
                            TextEntry::make('send_at')
                                ->label(fn (Message $record): string => $record->status === MessageStatus::Sent
                                    ? __(self::LANG.'.sent-at')
                                    : __(self::LANG.'.send-at'))
                                ->state(fn (Message $record) => $record->finished_at ?? $record->send_at)
                                ->dateTime()
                                ->placeholder('—'),
                        ]),

                        Grid::make(['default' => 3])
                            ->visible(fn (Message $record): bool => $record->status === MessageStatus::Sent)
                            ->schema([
                                TextEntry::make('sent_count')
                                    ->label(__(self::LANG.'.sent'))
                                    ->color('success'),
                                TextEntry::make('failed_count')
                                    ->label(__(self::LANG.'.failed'))
                                    ->color(fn (Message $record): string => $record->failed_count > 0 ? 'danger' : 'gray'),
                                TextEntry::make('skipped_count')
                                    ->label(__(self::LANG.'.skipped'))
                                    ->hintIcon('heroicon-o-information-circle', tooltip: __(self::LANG.'.skipped-help')),
                            ]),

                        IconEntry::make('is_important')
                            ->label(__(self::LANG.'.important'))
                            ->boolean()
                            ->visible(fn (Message $record): bool => $record->is_important)
                            ->helperText(fn (Message $record): ?string => $record->importantBy
                                ? __(self::LANG.'.important-by', ['name' => $record->importantBy->name])
                                : null),
                    ]),

                Section::make(__(self::LANG.'.content'))
                    ->schema([
                        TextEntry::make('subject')
                            ->label(__(self::LANG.'.subject'))
                            ->visible(fn (Message $record): bool => $record->send_email),
                        // Plain text, escaped: never rendered as HTML.
                        TextEntry::make('body')
                            ->hiddenLabel()
                            ->extraAttributes(['style' => 'white-space: pre-line']),
                    ]),
            ]);
    }

    public static function channels(Message $record): string
    {
        return collect([
            $record->send_sms ? __('customer-messages::enums.channel.sms') : null,
            $record->send_email ? __('customer-messages::enums.channel.email') : null,
        ])->filter()->implode(', ');
    }

    public static function audience(Message $record): string
    {
        $label = $record->audience->getLabel();

        if ($record->tag) {
            return $label.': '.$record->tag->name;
        }

        return $label;
    }
}
