<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Models\Letter;
use Systems365\Support\Policies\LetterPolicy;
use Systems365\Support\Services\LetterWriter;
use Systems365\Support\Support\LetterDocument;

class LetterForm
{
    public static function configure(Schema $schema): Schema
    {
        $isTemplate = fn ($livewire, ?Letter $record): bool => $record?->is_template ?? (bool) ($livewire->isTemplate ?? false);

        return $schema
            ->components([
                // Live letterhead preview (owner, 2026-12-26): the letter as it
                // will print, on the company's letterhead, above the editor so the
                // writer sees the result while typing (owner decision). One column,
                // so it stacks the same way on a phone.
                Section::make(__('support::letters.form.preview'))
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Html::make(fn (Get $get, ?Letter $record): HtmlString => LetterForm::preview($get, $record)),
                    ]),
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
                            // Only the kinds this person may write: agreements
                            // and legal are gated apart (2026-12-24), and
                            // LetterWriter refuses any other type anyway.
                            ->options(fn (?Letter $record): array => LetterForm::typeOptions($record))
                            ->default(LetterType::LETTER->value)
                            ->live()
                            ->required()
                            ->native(false),
                        DatePicker::make('letter_date')
                            ->label(__('support::letters.form.date'))
                            ->default(now())
                            ->live()
                            ->visible(fn ($livewire, ?Letter $record): bool => ! $isTemplate($livewire, $record)),
                        TextInput::make('subject')
                            ->label(fn ($livewire, ?Letter $record): string => $isTemplate($livewire, $record)
                                ? __('support::letters.form.template-name')
                                : __('support::letters.form.subject'))
                            ->required()
                            ->maxLength(255)
                            ->live(debounce: 600)
                            ->columnSpanFull(),
                        TextInput::make('recipient_name')
                            ->label(__('support::letters.form.recipient-name'))
                            ->maxLength(255)
                            ->live(debounce: 600)
                            ->visible(fn ($livewire, ?Letter $record): bool => ! $isTemplate($livewire, $record)),
                        Textarea::make('recipient_address')
                            ->label(__('support::letters.form.recipient-address'))
                            ->rows(3)
                            ->maxLength(2000)
                            ->live(debounce: 600)
                            ->visible(fn ($livewire, ?Letter $record): bool => ! $isTemplate($livewire, $record)),
                        Textarea::make('body')
                            ->label(__('support::letters.form.body'))
                            ->rows(16)
                            ->autosize()
                            ->maxLength(20000)
                            ->live(debounce: 600)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * The real letter layout (LetterDocument::preview(), the printed path)
     * in a sandboxed frame, as the letterhead page does: its styles stay
     * out of the page, scripts never run, and srcdoc is escaped as an
     * attribute value. The letterhead is the record's own company on edit,
     * the current company on create, never another one.
     */
    public static function preview(Get $get, ?Letter $record): HtmlString
    {
        $values = collect(['type', 'subject', 'recipient_name', 'recipient_address', 'body', 'letter_date'])
            ->mapWithKeys(fn (string $field): array => [$field => $get($field)])
            ->all();

        return static::previewFor($record, $values);
    }

    /**
     * @param  array<string, mixed>  $values  the form's current text
     */
    public static function previewFor(?Letter $record, array $values): HtmlString
    {
        $companyId = $record ? (int) $record->company_id : (int) current_company_id();

        $html = view('support::pdfs.document', ['document' => LetterDocument::preview($companyId, $values, $record?->number)])->render();

        return new HtmlString(
            '<iframe sandbox="" title="'.e(__('support::letters.form.preview')).'" srcdoc="'.e($html).'" '
            .'style="width: 100%; min-height: 720px; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff;"></iframe>'
        );
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(?Letter $record = null): array
    {
        $user = auth()->user();
        $companyId = $record ? (int) $record->company_id : current_company_id();

        if (! $user instanceof User) {
            return [];
        }

        $policy = app(LetterPolicy::class);

        return collect(LetterType::options())
            ->filter(fn (string $label, string $value): bool => $record
                ? $policy->updateAs($user, $record, $value)
                : $policy->createIn($user, $companyId, $value))
            ->all();
    }
}
