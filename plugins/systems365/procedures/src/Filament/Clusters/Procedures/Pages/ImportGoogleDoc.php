<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Pages;

use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Schemas\ProcedureForm;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Services\GoogleDocImport;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\ImportUpload;

/**
 * Import from Google Docs (plan 12 Task 10, D-SOP-13): choose a folder and
 * the file, see what it would become, then make the drafts. The page only
 * collects; GoogleDocImport repeats every guard and reads the file again,
 * because a Livewire call can be sent without this page.
 */
class ImportGoogleDoc extends Page
{
    protected const LANG = 'procedures::google-docs';

    protected static ?string $cluster = Procedures::class;

    protected static ?string $slug = 'import-google-docs';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 5;

    protected string $view = 'procedures::filament.pages.import-google-doc';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Shown to the person only; the import never reads it.
     *
     * @var list<array{title: string, steps: int, photos: int, skipped: int}>|null
     */
    #[Locked]
    public ?array $preview = null;

    /**
     * The permission to write a new procedure, which is what the import
     * does; the page has no Shield permission of its own (excluded in
     * config/filament-shield.php), as the Library.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ProceduresAccess::enabledForCurrent()
            && ProceduresAccess::mayCreate($user, ProceduresAccess::currentCompanyId());
    }

    public static function getNavigationLabel(): string
    {
        return __(self::LANG.'.navigation');
    }

    public function getTitle(): string
    {
        return __(self::LANG.'.title');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                FileUpload::make('file')
                    ->label(__(self::LANG.'.file'))
                    ->helperText(__(self::LANG.'.file-help', ['max' => GoogleDocImport::MAX_ZIP_KB / 1024]))
                    ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])
                    ->maxSize(GoogleDocImport::MAX_ZIP_KB)
                    ->storeFiles(false)
                    ->required(),
                Select::make('folder_id')
                    ->label(__(self::LANG.'.folder'))
                    ->options(fn (): array => ProcedureForm::folderOptions())
                    ->default(fn (): ?int => ProcedureForm::defaultFolderId())
                    ->searchable()
                    ->required()
                    ->helperText(fn (): ?string => ProcedureForm::folderOptions() === [] ? __('procedures::procedures.editor.fields.folder-none') : null),
                Toggle::make('one_per_file')
                    ->label(__(self::LANG.'.one-per-file'))
                    ->helperText(__(self::LANG.'.one-per-file-help'))
                    ->default(false),
            ]);
    }

    /**
     * Another file: what is on screen no longer describes it.
     */
    public function updatedData(mixed $value, ?string $key = null): void
    {
        if (str_starts_with((string) $key, 'file')) {
            $this->preview = null;
        }
    }

    public function check(GoogleDocImport $import): void
    {
        // Nothing of an earlier file stays on screen when this one is refused.
        $this->preview = null;

        $state = $this->form->getState();

        $this->preview = $this->withFile(
            $state['file'] ?? null,
            fn (UploadedFile $file): array => $import->preview($file, (int) ProceduresAccess::currentCompanyId(), auth()->user(), (bool) ($state['one_per_file'] ?? false)),
        );
    }

    public function import(GoogleDocImport $import): void
    {
        $state = $this->form->getState();
        $folder = Folder::withoutGlobalScopes()->whereKey((int) $state['folder_id'])->first();

        if (! $folder) {
            throw ValidationException::withMessages(['data.folder_id' => __('procedures::procedures.writer.folder-not-found')]);
        }

        $drafts = $this->withFile(
            $state['file'] ?? null,
            fn (UploadedFile $file): array => $import->import($file, $folder, auth()->user(), (bool) ($state['one_per_file'] ?? false)),
        );

        // The upload is the company's document: not kept once read. It also
        // leaves a second click nothing to import twice.
        $file = is_array($state['file']) ? reset($state['file']) : $state['file'];

        if ($file instanceof TemporaryUploadedFile) {
            $file->delete();
        }

        Notification::make()
            ->success()
            ->title(trans_choice(self::LANG.'.done', count($drafts), ['count' => count($drafts)]))
            ->body(__(self::LANG.'.done-body'))
            ->send();

        $this->redirect(Library::getUrl(['folder' => $folder->getKey()]));
    }

    /**
     * The service names its errors after what it checks; here they belong
     * under the form's own fields.
     *
     * @template T
     *
     * @param  callable(UploadedFile): T  $use
     * @return T
     */
    protected function withFile(mixed $file, callable $use): mixed
    {
        $resolved = ImportUpload::resolve($file, 'sop-');

        if ($resolved === null) {
            throw ValidationException::withMessages(['data.file' => __(self::LANG.'.errors.unreadable')]);
        }

        $file = is_array($file) ? reset($file) : $file;
        $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : 'document.zip';

        try {
            return $use(new UploadedFile($resolved[0], $name, test: true));
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn (array $messages, string $key): array => [$key === 'folder_id' ? 'data.folder_id' : 'data.file' => $messages])
                ->all());
        } finally {
            if ($resolved[2]) {
                @unlink($resolved[0]);
            }
        }
    }
}
