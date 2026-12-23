<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Models\Letter;
use Systems365\Support\Services\LetterWriter;

class LetterForm
{
    public static function configure(Schema $schema): Schema
    {
        $isTemplate = fn ($livewire, ?Letter $record): bool => $record?->is_template ?? (bool) ($livewire->isTemplate ?? false);

        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('template_id')
                            ->label(__('support::letters.form.template'))
                            ->helperText(__('support::letters.form.template-help'))
                            // Only the current company's templates; LetterWriter
                            // refuses any other id that is sent anyway.
                            ->options(fn (): array => LetterWriter::templateOptions(current_company_id()))
                            ->searchable()
                            ->live()
                            ->visible(fn ($livewire, ?Letter $record, string $operation): bool => $operation === 'create' && ! $isTemplate($livewire, $record))
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $template = filled($state) ? LetterWriter::template((int) $state, current_company_id()) : null;

                                if ($template === null) {
                                    return;
                                }

                                $set('type', $template->type?->value);
                                $set('subject', $template->subject);
                                $set('body', $template->body);
                            })
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label(__('support::letters.form.type'))
                            ->options(LetterType::options())
                            ->default(LetterType::LETTER->value)
                            ->required()
                            ->native(false),
                        DatePicker::make('letter_date')
                            ->label(__('support::letters.form.date'))
                            ->default(now())
                            ->visible(fn ($livewire, ?Letter $record): bool => ! $isTemplate($livewire, $record)),
                        TextInput::make('subject')
                            ->label(fn ($livewire, ?Letter $record): string => $isTemplate($livewire, $record)
                                ? __('support::letters.form.template-name')
                                : __('support::letters.form.subject'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('recipient_name')
                            ->label(__('support::letters.form.recipient-name'))
                            ->maxLength(255)
                            ->visible(fn ($livewire, ?Letter $record): bool => ! $isTemplate($livewire, $record)),
                        Textarea::make('recipient_address')
                            ->label(__('support::letters.form.recipient-address'))
                            ->rows(3)
                            ->maxLength(2000)
                            ->visible(fn ($livewire, ?Letter $record): bool => ! $isTemplate($livewire, $record)),
                        Textarea::make('body')
                            ->label(__('support::letters.form.body'))
                            ->rows(16)
                            ->autosize()
                            ->maxLength(20000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
