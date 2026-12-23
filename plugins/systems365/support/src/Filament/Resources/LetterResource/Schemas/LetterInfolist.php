<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\Support\Models\Letter;

class LetterInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $isLetter = fn (Letter $record): bool => ! $record->is_template;

        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('number')
                            ->label(__('support::letters.table.number'))
                            ->visible($isLetter)
                            ->placeholder('—'),
                        TextEntry::make('type')
                            ->label(__('support::letters.form.type'))
                            ->formatStateUsing(fn (Letter $record): string => $record->type?->label() ?? '')
                            ->badge(),
                        TextEntry::make('letter_date')
                            ->label(__('support::letters.form.date'))
                            ->date()
                            ->visible($isLetter)
                            ->placeholder('—'),
                        TextEntry::make('recipient_name')
                            ->label(__('support::letters.form.recipient-name'))
                            ->visible($isLetter)
                            ->placeholder('—'),
                        // Plain text with its line breaks; Filament escapes it.
                        TextEntry::make('recipient_address')
                            ->label(__('support::letters.form.recipient-address'))
                            ->visible($isLetter)
                            ->extraAttributes(['style' => 'white-space: pre-line'])
                            ->placeholder('—')
                            ->columnSpan(2),
                        TextEntry::make('subject')
                            ->label(fn (Letter $record): string => $record->is_template
                                ? __('support::letters.form.template-name')
                                : __('support::letters.form.subject'))
                            ->weight('bold')
                            ->columnSpanFull(),
                        TextEntry::make('body')
                            ->label(__('support::letters.form.body'))
                            ->extraAttributes(['style' => 'white-space: pre-line'])
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
