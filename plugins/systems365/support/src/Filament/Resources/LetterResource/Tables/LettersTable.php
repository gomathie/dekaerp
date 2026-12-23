<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Filament\Resources\LetterResource\Actions\DownloadLetterAction;
use Systems365\Support\Models\Letter;
use Systems365\Support\Services\LetterWriter;

class LettersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label(__('support::letters.table.number'))
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('subject')
                    ->label(__('support::letters.form.subject'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('type')
                    ->label(__('support::letters.form.type'))
                    ->formatStateUsing(fn (Letter $record): string => $record->type?->label() ?? '')
                    ->badge(),
                TextColumn::make('recipient_name')
                    ->label(__('support::letters.form.recipient-name'))
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('letter_date')
                    ->label(__('support::letters.form.date'))
                    ->date()
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('support::letters.form.type'))
                    ->options(LetterType::options()),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DownloadLetterAction::make(),
                    // Through LetterWriter, which asks the policy again.
                    DeleteAction::make()
                        ->using(function (Letter $record): bool {
                            app(LetterWriter::class)->delete($record);

                            return true;
                        }),
                ]),
            ]);
    }
}
