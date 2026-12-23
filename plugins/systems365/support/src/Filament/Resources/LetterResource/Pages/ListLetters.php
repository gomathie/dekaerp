<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Filament\Resources\LetterResource\Schemas\LetterForm;
use Systems365\Support\Models\Letter;
use Systems365\Support\Policies\LetterPolicy;
use Systems365\Support\Services\LetterheadWriter;
use Systems365\Support\Services\WordLetterImport;
use Systems365\Support\Support\CompanyLetterhead;
use Systems365\Support\Support\LetterDocument;

class ListLetters extends ListRecords
{
    protected static string $resource = LetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->letterheadAction(),
            $this->uploadWordAction(),
            Action::make('newTemplate')
                ->label(__('support::letters.actions.new-template'))
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', Letter::class))
                ->url(LetterResource::getUrl('create', ['template' => 1])),
            Action::make('newLetter')
                ->label(__('support::letters.actions.new-letter'))
                ->icon('heroicon-o-plus-circle')
                ->visible(fn (): bool => Gate::allows('create', Letter::class))
                ->url(LetterResource::getUrl('create')),
        ];
    }

    /**
     * Tabs by kind (HiTrace, user 2026-12-24: "a tab for agreements and
     * legal"). Filters only: the same list query, permissions and writer.
     * The type tabs show letters and templates alike, so a company's
     * agreement templates sit with its agreements.
     */
    public function getTabs(): array
    {
        $agreements = LetterType::agreementValues();

        // The list query already leaves out a kind the person may not list
        // (LetterResource::getEloquentQuery); its tab is not offered either.
        return array_filter([
            'all'     => Tab::make(__('support::letters.tabs.all')),
            'letters' => static::mayListKind(false) ? Tab::make(__('support::letters.tabs.letters'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotIn('type', $agreements)) : null,
            'agreements' => static::mayListKind(true) ? Tab::make(__('support::letters.tabs.agreements'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('type', $agreements)) : null,
            'templates' => Tab::make(__('support::letters.tabs.templates'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_template', true)),
        ]);
    }

    /**
     * Upload a Word file onto the letterhead (2026-12-24). Every rule is in
     * WordLetterImport and LetterWriter; the button only hides what they
     * would refuse.
     */
    protected function uploadWordAction(): Action
    {
        return Action::make('uploadWord')
            ->label(__('support::letters.actions.upload-word'))
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('create', Letter::class))
            ->schema([
                FileUpload::make('file')
                    ->label(__('support::letters.upload.file'))
                    ->helperText(__('support::letters.upload.file-help', ['max' => WordLetterImport::MAX_BYTES / 1024 / 1024]))
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                    ->maxSize((int) (WordLetterImport::MAX_BYTES / 1024))
                    ->storeFiles(false)
                    ->required(),
                Select::make('type')
                    ->label(__('support::letters.form.type'))
                    ->options(fn (): array => LetterForm::typeOptions())
                    ->default(function (): ?string {
                        $options = LetterForm::typeOptions();
                        $wanted = $this->activeTab === 'letters' ? LetterType::LETTER->value : LetterType::AGREEMENT->value;

                        return array_key_exists($wanted, $options) ? $wanted : array_key_first($options);
                    })
                    ->required(),
                Toggle::make('is_template')
                    ->label(__('support::letters.upload.as-template'))
                    ->default(fn (): bool => $this->activeTab === 'templates'),
            ])
            ->action(function (array $data, WordLetterImport $import): void {
                $file = $data['file'] ?? null;

                if (! $file instanceof UploadedFile) {
                    return;
                }

                $letter = $import->import(
                    $file->getRealPath(),
                    $file->getClientOriginalName(),
                    (string) ($data['type'] ?? ''),
                    (bool) ($data['is_template'] ?? false),
                );

                Notification::make()->success()->title(__('support::letters.upload.done'))->send();

                $this->redirect(LetterResource::getUrl('edit', ['record' => $letter]));
            });
    }

    /**
     * The company's letterhead, every line editable, with a live preview of a
     * letter beside the form (2026-12-24). Saved only by LetterheadWriter.
     */
    protected function letterheadAction(): Action
    {
        return Action::make('letterhead')
            ->label(__('support::letters.actions.letterhead'))
            ->icon('heroicon-o-identification')
            ->color('gray')
            ->modalWidth(Width::SevenExtraLarge)
            ->visible(fn (): bool => static::mayEditLetterhead())
            ->fillForm(fn (): array => CompanyLetterhead::values((int) current_company_id()))
            ->schema([
                Grid::make(['default' => 1, 'lg' => 2])->schema([
                    Group::make([
                        TextInput::make('company_name')->label(__('support::letters.letterhead.company-name'))->maxLength(255)->live(onBlur: true),
                        TextInput::make('tagline')->label(__('support::letters.letterhead.tagline'))->maxLength(255)->live(onBlur: true),
                        Textarea::make('address')->label(__('support::letters.letterhead.address'))->rows(3)->maxLength(1000)->live(onBlur: true),
                        Grid::make(2)->schema([
                            TextInput::make('phone')->label(__('support::letters.letterhead.phone'))->maxLength(100)->live(onBlur: true),
                            TextInput::make('email')->label(__('support::letters.letterhead.email'))->email()->maxLength(255)->live(onBlur: true),
                        ]),
                        TextInput::make('website')->label(__('support::letters.letterhead.website'))->maxLength(255)->live(onBlur: true),
                        Textarea::make('registration')->label(__('support::letters.letterhead.registration'))->rows(2)->maxLength(1000)->live(onBlur: true),
                        Textarea::make('footer')->label(__('support::letters.letterhead.footer'))->rows(2)->maxLength(1000)->live(onBlur: true),
                        Grid::make(2)->schema([
                            ColorPicker::make('accent_color')->label(__('support::letters.letterhead.accent'))->regex('/^#[0-9a-fA-F]{6}$/')->live(),
                            Radio::make('logo_position')
                                ->label(__('support::letters.letterhead.logo-position'))
                                ->options([
                                    'left'   => __('support::letters.letterhead.logo-left'),
                                    'center' => __('support::letters.letterhead.logo-center'),
                                ])
                                ->inline()
                                ->live(),
                        ]),
                    ]),
                    // The preview is the real letter layout in a sandboxed
                    // frame: its styles stay out of the page, and srcdoc is
                    // escaped as an attribute value.
                    Html::make(fn (Get $get): HtmlString => static::preview($get)),
                ]),
            ])
            ->action(function (array $data, LetterheadWriter $writer): void {
                $writer->save((int) current_company_id(), $data);

                Notification::make()->success()->title(__('support::letters.letterhead.saved'))->send();
            });
    }

    protected static function preview(Get $get): HtmlString
    {
        $companyId = (int) current_company_id();
        $values = collect(['company_name', 'tagline', 'address', 'phone', 'email', 'website', 'registration', 'footer', 'accent_color', 'logo_position'])
            ->mapWithKeys(fn (string $field): array => [$field => $get($field)])
            ->all();

        $html = view('support::pdfs.document', ['document' => LetterDocument::sample($companyId, $values)])->render();

        return new HtmlString(
            '<iframe sandbox="" title="'.e(__('support::letters.letterhead.preview')).'" srcdoc="'.e($html).'" '
            .'style="width: 100%; min-height: 640px; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff;"></iframe>'
        );
    }

    public static function mayListKind(bool $agreements): bool
    {
        $user = auth()->user();

        return $user instanceof User && app(LetterPolicy::class)->mayListKind($user, current_company_id(), $agreements);
    }

    public static function mayEditLetterhead(): bool
    {
        $user = auth()->user();

        return $user instanceof User && app(LetterPolicy::class)->updateLetterheadIn($user, current_company_id());
    }
}
