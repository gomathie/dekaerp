<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\StepPhoto;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\CompanyMembers;
use Systems365\Support\Services\CompanyContext;

/**
 * The procedure editor (plan 12 Task 5). It only collects values: every
 * write goes through ProcedureWriter, which re-reads every id past the
 * scopes and refuses another company's folder, owner or product. The lists
 * here offer the current company's own rows so nobody is shown a choice the
 * writer would refuse.
 */
class ProcedureForm
{
    protected const LANG = 'procedures::procedures.editor';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__(self::LANG.'.sections.about'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label(__(self::LANG.'.fields.title'))
                            ->placeholder(__(self::LANG.'.fields.title-placeholder'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('summary')
                            ->label(__(self::LANG.'.fields.summary'))
                            ->rows(2)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                        Select::make('folder_id')
                            ->label(__(self::LANG.'.fields.folder'))
                            ->options(fn (): array => static::folderOptions())
                            ->searchable()
                            ->required()
                            ->default(fn (): ?int => static::defaultFolderId())
                            ->helperText(fn (): ?string => static::folderOptions() === [] ? __(self::LANG.'.fields.folder-none') : null),
                        Select::make('owner_id')
                            ->label(__(self::LANG.'.fields.owner'))
                            ->options(fn (): array => CompanyMembers::options())
                            ->searchable()
                            ->default(fn (): ?int => auth()->id()),
                        ToggleButtons::make('difficulty')
                            ->label(__(self::LANG.'.fields.difficulty'))
                            ->options(Difficulty::class)
                            ->default(Difficulty::EASY->value)
                            ->inline()
                            ->required(),
                        TextInput::make('minutes')
                            ->label(__(self::LANG.'.fields.minutes'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(10000),
                        TagsInput::make('tags')
                            ->label(__(self::LANG.'.fields.tags'))
                            ->placeholder(__(self::LANG.'.fields.tags-placeholder'))
                            ->nestedRecursiveRules(['max:100'])
                            ->default([]),
                        TextInput::make('check_every_days')
                            ->label(__(self::LANG.'.fields.check-every-days'))
                            ->helperText(__(self::LANG.'.fields.check-every-days-helper'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(3650)
                            ->default(90),
                    ]),

                Section::make(__(self::LANG.'.sections.before'))
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        Select::make('product_ids')
                            ->label(__(self::LANG.'.fields.products'))
                            ->multiple()
                            ->searchable()
                            ->maxItems(ProcedureWriter::MAX_PRODUCTS)
                            ->getSearchResultsUsing(fn (string $search): array => static::productOptions($search))
                            ->getOptionLabelsUsing(fn (array $values): array => static::productLabels($values))
                            ->default([])
                            ->columnSpanFull(),
                        Textarea::make('tools')
                            ->label(__(self::LANG.'.fields.tools'))
                            ->placeholder(__(self::LANG.'.fields.tools-placeholder'))
                            ->rows(3)
                            ->maxLength(5000),
                        Textarea::make('safety_note')
                            ->label(__(self::LANG.'.fields.safety-note'))
                            ->placeholder(__(self::LANG.'.fields.safety-note-placeholder'))
                            ->rows(3)
                            ->maxLength(5000),
                    ]),

                Section::make(__(self::LANG.'.sections.steps'))
                    ->description(__(self::LANG.'.sections.steps-description'))
                    ->schema([
                        Repeater::make('steps')
                            ->hiddenLabel()
                            ->addActionLabel(__(self::LANG.'.fields.add-step'))
                            ->reorderable()
                            ->collapsible()
                            ->cloneable(false)
                            ->maxItems(ProcedureWriter::MAX_STEPS)
                            ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? (string) $state['title'] : null)
                            ->default([])
                            ->schema([
                                Hidden::make('id'),
                                TextInput::make('title')
                                    ->label(__(self::LANG.'.fields.step-title'))
                                    ->required()
                                    ->maxLength(255),
                                Textarea::make('body')
                                    ->label(__(self::LANG.'.fields.step-body'))
                                    ->helperText(__(self::LANG.'.fields.step-body-helper'))
                                    ->rows(4)
                                    ->maxLength(20000),
                                TextInput::make('command')
                                    ->label(__(self::LANG.'.fields.step-command'))
                                    ->helperText(__(self::LANG.'.fields.step-command-helper'))
                                    ->extraInputAttributes(['style' => 'font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;', 'spellcheck' => 'false'])
                                    ->maxLength(5000),
                                Repeater::make('photos')
                                    ->label(__(self::LANG.'.fields.photos'))
                                    ->addActionLabel(__(self::LANG.'.fields.add-photo'))
                                    ->maxItems(ProcedureWriter::MAX_PHOTOS_PER_STEP)
                                    ->reorderable()
                                    ->cloneable(false)
                                    ->default([])
                                    ->grid(2)
                                    ->schema([
                                        static::photoUpload(),
                                        TextInput::make('caption')
                                            ->label(__(self::LANG.'.fields.caption'))
                                            ->maxLength(255),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Photos are stored only by ProcedureFiles::storePhoto(): the type is
     * read from the content, the name is ours, under the company prefix
     * (D-SOP-10). Filament's own store would trust the browser's type and
     * name. A removed photo is not deleted from storage: published
     * versions still show it.
     */
    protected static function photoUpload(): FileUpload
    {
        return FileUpload::make('path')
            ->label(__(self::LANG.'.fields.photo'))
            ->image()
            ->disk('public')
            ->required()
            ->preserveFilenames(false)
            // Why: Filament looks for a saved path on the record's own
            // attributes. These photos are rows of the steps, so without this
            // a saved photo was not shown and every save of a procedure with
            // photos was refused as tampered.
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file, ?Procedure $record): bool => static::isOwnPhoto($file, $record))
            ->fetchFileInformation(false)
            ->acceptedFileTypes(array_keys(ProcedureFiles::PHOTO_TYPES))
            ->maxSize(ProcedureFiles::PHOTO_MAX_KB)
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file, Component $livewire, ?Procedure $record): string => ProcedureFiles::storePhoto(
                $file,
                static::uploadCompanyId($livewire, $record),
            ))
            ->getUploadedFileUsing(fn (string $file, Component $livewire, ?Procedure $record): array => [
                'name' => basename($file),
                'size' => 0,
                'type' => null,
                'url'  => (string) ProcedureFiles::urlFor(static::uploadCompanyId($livewire, $record), $file),
            ])
            ->deleteUploadedFileUsing(fn (): bool => true);
    }

    /**
     * A path already saved on one of this procedure's steps, and nothing
     * else: another procedure's photo, also of this company, is refused.
     */
    public static function isOwnPhoto(string $path, ?Procedure $record): bool
    {
        return $record !== null && StepPhoto::withoutGlobalScopes()
            ->where('path', $path)
            ->where('company_id', $record->company_id)
            ->whereIn('step_id', Step::withoutGlobalScopes()->where('procedure_id', $record->getKey())->select('id'))
            ->exists();
    }

    /**
     * The company a new photo is stored for: the procedure's own (an editor
     * of it), or for a new procedure the chosen folder's (someone who may
     * create there). Anything else stores nothing.
     */
    public static function uploadCompanyId(Component $livewire, ?Procedure $record): int
    {
        $user = auth()->user();

        $companyId = $record?->exists
            ? (int) Procedure::withoutGlobalScopes()->whereKey($record->getKey())->value('company_id')
            : (int) Folder::withoutGlobalScopes()->whereKey((int) data_get($livewire, 'data.folder_id'))->value('company_id');

        $allowed = $user instanceof User
            && $companyId > 0
            && in_array($companyId, array_map('intval', static::activeIds()), true)
            && ($record?->exists ? ProceduresAccess::mayEdit($user, $companyId) : ProceduresAccess::mayCreate($user, $companyId));

        if (! $allowed) {
            throw ValidationException::withMessages([
                'data.folder_id' => __('procedures::procedures.writer.folder-not-found'),
            ]);
        }

        return $companyId;
    }

    /**
     * "Space › Folder › Sub-folder" for every folder of the current company.
     *
     * @return array<int, string>
     */
    public static function folderOptions(): array
    {
        return once(function (): array {
            $companyId = ProceduresAccess::currentCompanyId();

            if (! $companyId) {
                return [];
            }

            $spaces = Space::withoutGlobalScopes()->where('company_id', $companyId)->pluck('name', 'id');
            $folders = Folder::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->orderBy('sort')
                ->orderBy('name')
                ->get(['id', 'space_id', 'parent_id', 'name'])
                ->keyBy('id');

            $options = [];

            foreach ($folders as $folder) {
                $names = [];
                $seen = [];
                $node = $folder;

                while ($node && ! isset($seen[$node->id]) && count($seen) < Folder::MAX_DEPTH) {
                    $seen[$node->id] = true;
                    array_unshift($names, (string) $node->name);
                    $node = $node->parent_id ? $folders->get($node->parent_id) : null;
                }

                array_unshift($names, (string) ($spaces[$folder->space_id] ?? ''));
                $options[(int) $folder->id] = implode(' › ', array_filter($names, 'filled'));
            }

            asort($options, SORT_NATURAL | SORT_FLAG_CASE);

            return $options;
        });
    }

    /**
     * The ?folder= the library's New procedure button passes, only when it
     * is one of the current company's folders.
     */
    public static function defaultFolderId(): ?int
    {
        $folderId = (int) request()->query('folder');

        return array_key_exists($folderId, static::folderOptions()) ? $folderId : null;
    }

    /**
     * The current company's own or shared products, the same rule as
     * ProcedureWriter::productsFor().
     *
     * @return array<int, string>
     */
    public static function productOptions(string $search): array
    {
        $companyId = ProceduresAccess::currentCompanyId();

        if (! $companyId) {
            return [];
        }

        $search = addcslashes(mb_substr(trim($search), 0, 100), '\\%_');

        return Product::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->when($search !== '', fn ($query) => $query->where('name', 'ilike', '%'.$search.'%'))
            ->orderBy('name')
            ->limit(50)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    public static function productLabels(array $values): array
    {
        $companyId = ProceduresAccess::currentCompanyId();
        $ids = array_values(array_filter(array_map('intval', $values)));

        if (! $companyId || $ids === []) {
            return [];
        }

        return Product::withoutGlobalScopes()
            ->whereIn('id', $ids)
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, int|string>
     */
    protected static function activeIds(): array
    {
        return app(CompanyContext::class)->activeIds();
    }
}
