<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;
use Systems365\Procedure\Models\Attachment;
use Systems365\Procedure\Models\FieldNote;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Policies\ProcedurePolicy;
use Systems365\Procedure\Services\FieldNotes;
use Systems365\Procedure\Services\ProcedureChecks;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureRemover;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Services\Training;
use Systems365\Procedure\Support\ProcedureDocument;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

/**
 * One procedure (plan 12 Task 5, mockup screens 2 and 3).
 *
 * Readers see the published version's snapshot (D-SOP-4), never the draft
 * columns: an editor may be halfway through a change. An editor may preview
 * the draft (?draft=1), shown under a "Draft" banner; a procedure never
 * published shows its draft to editors under the same banner.
 *
 * The id in the address is only a pointer. The procedure is read past the
 * scopes by key and then judged: one of the companies active in this
 * session, and ProcedurePolicy::view() asked directly (the super-admin
 * Gate::before would skip it). Every refusal is the same 404 as a missing
 * id (Review Focus 2), on every request, Livewire calls included, so a
 * caller learns nothing about which ids exist.
 */
class ReadProcedure extends Page
{
    protected static ?string $cluster = Procedures::class;

    protected static ?string $slug = 'read-procedure';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'procedures::filament.pages.read-procedure';

    #[Url]
    public ?int $procedure = null;

    /**
     * The step shown in step-by-step mode, counted from 1. Given in the
     * address (?step=2), it opens that step (D-SOP-11).
     */
    #[Url]
    public ?int $step = null;

    #[Url]
    public bool $draft = false;

    public bool $stepByStep = false;

    /**
     * The published version this page opened on, for "I have read this": if a
     * newer one is published meanwhile, Training refuses the confirm. Locked,
     * so the browser cannot claim to have shown another version.
     */
    #[Locked]
    public ?int $shownVersion = null;

    /**
     * Not HasPageShield: readers are everyone with the procedure read
     * permission (D-SOP-14), and this page is excluded from Shield. A
     * canAccess() written here replaces the trait's anyway (AGENTS.md).
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ProceduresAccess::enabledForCurrent()
            && ProceduresAccess::mayRead($user, ProceduresAccess::currentCompanyId());
    }

    /**
     * No side menu while reading: this page is not an entry of it, so a
     * phone showed an empty menu box above the first step. The breadcrumb
     * leads back to the library.
     *
     * @return array<int, mixed>
     */
    public function getSubNavigation(): array
    {
        return [];
    }

    public function mount(): void
    {
        $this->record();

        $this->shownVersion = $this->source() === 'version' ? (int) $this->version()->number : null;

        if ($this->step !== null && $this->stepCount() > 0) {
            $this->stepByStep = true;
            $this->step = $this->clampStep($this->step);
        }
    }

    public function getTitle(): string
    {
        return $this->document()['title'] ?: __('procedures::procedures.resources.procedure.label');
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /**
     * The procedure, judged on every request. Every refusal is a 404.
     */
    public function record(): Procedure
    {
        return once(function (): Procedure {
            $user = auth()->user();

            $record = $this->procedure
                ? Procedure::withoutGlobalScopes()->whereKey($this->procedure)->first()
                : null;

            $activeIds = array_map('intval', app(CompanyContext::class)->activeIds());

            abort_unless(
                $user instanceof User
                    && $record instanceof Procedure
                    && in_array((int) $record->company_id, $activeIds, true)
                    && app(ProcedurePolicy::class)->view($user, $record),
                404,
            );

            // The draft preview is for editors only; a reader asking for it
            // gets the same answer as for a missing id.
            abort_if($this->draft && ! $this->isEditor($record), 404);

            return $record;
        });
    }

    public function isEditor(?Procedure $record = null): bool
    {
        $record ??= $this->record();

        return ProceduresAccess::mayEdit(auth()->user(), (int) $record->company_id);
    }

    public function version(): ?Version
    {
        return once(fn (): ?Version => $this->record()->currentVersion());
    }

    /**
     * Which text this person sees: 'version' (published snapshot) or
     * 'draft' (editors only: asked for, or never published).
     */
    public function source(): string
    {
        if ($this->draft || ! $this->version()) {
            // ProcedurePolicy::view() lets a reader in only when published,
            // and a published procedure always has a version; this is the
            // backstop if a row ever says otherwise.
            abort_unless($this->isEditor(), 404);

            return 'draft';
        }

        return 'version';
    }

    /**
     * @return array<string, mixed>
     */
    public function document(): array
    {
        return once(fn (): array => $this->source() === 'draft'
            ? ProcedureDocument::fromDraft($this->record())
            : ProcedureDocument::fromVersion($this->version(), $this->record()));
    }

    public function stepCount(): int
    {
        return count($this->document()['steps']);
    }

    protected function clampStep(int $step): int
    {
        return max(1, min($step, max(1, $this->stepCount())));
    }

    public function startStepByStep(?int $step = null): void
    {
        $this->record();
        $this->stepByStep = true;
        $this->step = $this->clampStep($step ?? $this->step ?? 1);
    }

    public function showAllSteps(): void
    {
        $this->record();
        $this->stepByStep = false;
        $this->step = null;
    }

    public function nextStep(): void
    {
        $this->record();
        $this->stepByStep = true;
        $this->step = $this->clampStep(($this->step ?? 1) + 1);
    }

    public function previousStep(): void
    {
        $this->record();
        $this->stepByStep = true;
        $this->step = $this->clampStep(($this->step ?? 1) - 1);
    }

    public function photoUrl(string $path): ?string
    {
        return ProcedureFiles::isPath($path, ProcedureFiles::PHOTO)
            ? ProcedureFiles::urlFor((int) $this->record()->company_id, $path)
            : null;
    }

    /**
     * Space › folder › … for the breadcrumb, from the company's own rows.
     *
     * @return list<string>
     */
    /**
     * Where "Back to library" goes when the browser has no library page to
     * return to (a link opened from a message or a new tab).
     */
    public function libraryUrl(): string
    {
        return Library::getUrl();
    }

    public function trail(): array
    {
        $record = $this->record();
        $names = [];
        $seen = [];
        $folder = Folder::withoutGlobalScopes()->where('company_id', $record->company_id)->find($record->folder_id);

        while ($folder && ! isset($seen[$folder->id]) && count($seen) < Folder::MAX_DEPTH) {
            $seen[$folder->id] = true;
            array_unshift($names, (string) $folder->name);
            $spaceId = $folder->space_id;
            $folder = $folder->parent_id
                ? Folder::withoutGlobalScopes()->where('company_id', $record->company_id)->find($folder->parent_id)
                : null;
        }

        $space = isset($spaceId) ? Space::withoutGlobalScopes()->where('company_id', $record->company_id)->find($spaceId) : null;

        return $space ? [(string) $space->name, ...$names] : $names;
    }

    /**
     * @return Collection<int, Version>
     */
    public function versions(): Collection
    {
        return once(fn (): Collection => Version::withoutGlobalScopes()
            ->where('procedure_id', $this->record()->getKey())
            ->where('company_id', $this->record()->company_id)
            ->with('publishedBy:id,name')
            ->orderByDesc('number')
            ->limit(10)
            ->get(['id', 'procedure_id', 'company_id', 'number', 'published_by_id', 'published_at', 'note']));
    }

    /**
     * Files are kept on the procedure (Task 3); the published version lists
     * which of them readers may open (`attachment_ids`). The published view
     * shows only those, so a file added while preparing the next version
     * stays an editor's until it is published (review of f057d4b8d). The
     * draft preview (editors only) shows every file. Each link goes through
     * the download route, which asks ProcedureFiles::mayDownload() again.
     *
     * @return Collection<int, Attachment>
     */
    public function attachments(): Collection
    {
        $query = Attachment::withoutGlobalScopes()
            ->where('procedure_id', $this->record()->getKey())
            ->where('company_id', $this->record()->company_id);

        if ($this->source() === 'version') {
            $query->whereIn('id', ProcedureFiles::publishedAttachmentIds($this->record()));
        }

        return $query
            ->orderBy('id')
            ->get(['id', 'procedure_id', 'company_id', 'original_name', 'size']);
    }

    public function editUrl(): ?string
    {
        return $this->isEditor() ? ProcedureResource::getUrl('edit', ['record' => $this->record()->getKey()]) : null;
    }

    public function previewUrl(bool $draft): string
    {
        return static::getUrl(array_filter(['procedure' => $this->record()->getKey(), 'draft' => $draft ? 1 : null]));
    }

    public function stateLabel(): ?string
    {
        $record = $this->record();

        return match (true) {
            $this->source() === 'draft' && $this->version() !== null => __('procedures::procedures.read.draft-preview'),
            $this->source() === 'draft'                              => __('procedures::procedures.read.draft-only'),
            $record->state === ProcedureState::ARCHIVED              => __('procedures::procedures.read.archived'),
            default                                                  => null,
        };
    }

    public function publishAction(): Action
    {
        return Action::make('publish')
            ->label(__('procedures::procedures.read.publish'))
            ->icon('heroicon-o-paper-airplane')
            ->visible(fn (): bool => $this->record()->state !== ProcedureState::ARCHIVED
                && ProceduresAccess::mayPublish(auth()->user(), (int) $this->record()->company_id))
            ->modalHeading(__('procedures::procedures.read.publish-heading'))
            ->modalDescription(__('procedures::procedures.read.publish-description'))
            ->modalSubmitActionLabel(__('procedures::procedures.read.publish'))
            ->schema([
                Textarea::make('note')
                    ->label(__('procedures::procedures.read.publish-note'))
                    ->rows(2)
                    ->maxLength(Publisher::MAX_NOTE),
                Checkbox::make('ask_reread')
                    ->label(__('procedures::procedures.read.ask-reread')),
            ])
            ->action(function (array $data): void {
                try {
                    $version = app(Publisher::class)->publish(
                        $this->record(),
                        auth()->user(),
                        filled($data['note'] ?? null) ? (string) $data['note'] : null,
                        (bool) ($data['ask_reread'] ?? false),
                    );
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                } catch (AuthorizationException|ProceduresNotEnabledException $exception) {
                    Notification::make()->danger()->title(__('procedures::procedures.publisher.not-allowed'))->send();

                    return;
                }

                Notification::make()->success()
                    ->title(__('procedures::procedures.read.published', ['number' => $version->number]))
                    ->send();

                $this->redirect($this->previewUrl(false));
            });
    }

    /**
     * Restore an archived procedure (owner, 2026-12-28): the same people who
     * may archive it. ProcedureRemover::restore() repeats every check.
     */
    public function restoreArchivedAction(): Action
    {
        return Action::make('restoreArchived')
            ->label(__('procedures::procedures.read.restore-archived'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('primary')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading(__('procedures::procedures.read.restore-archived-heading'))
            ->modalDescription(__('procedures::procedures.read.restore-archived-description'))
            ->visible(fn (): bool => $this->record()->state === ProcedureState::ARCHIVED
                && ProceduresAccess::mayDelete(auth()->user(), (int) $this->record()->company_id))
            ->action(function (): void {
                try {
                    app(ProcedureRemover::class)->restore($this->record(), auth()->user());
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                } catch (AuthorizationException|ProceduresNotEnabledException) {
                    Notification::make()->danger()->title(__('procedures::procedures.remover.not-allowed-restore'))->send();

                    return;
                }

                Notification::make()->success()->title(__('procedures::procedures.read.restored-archived'))->send();

                $this->redirect(ReadProcedure::getUrl(['procedure' => $this->record()->getKey()]));
            });
    }

    /**
     * Delete (user, 2026-12-24), for whoever holds delete_procedure_procedure
     * in the procedure's company. ProcedureRemover repeats every check and
     * decides: never published, deleted for good; published, archived
     * (D-SOP-14, versions are immutable history).
     */
    public function removeAction(): Action
    {
        $published = fn (): bool => $this->version() !== null;

        return Action::make('remove')
            ->label(__('procedures::procedures.read.delete'))
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->visible(fn (): bool => $this->record()->state !== ProcedureState::ARCHIVED
                && ProceduresAccess::mayDelete(auth()->user(), (int) $this->record()->company_id))
            ->modalHeading(fn (): string => __('procedures::procedures.read.delete-heading'))
            ->modalDescription(fn (): string => $published()
                ? __('procedures::procedures.read.delete-published')
                : __('procedures::procedures.read.delete-draft'))
            ->modalSubmitActionLabel(fn (): string => $published()
                ? __('procedures::procedures.read.archive')
                : __('procedures::procedures.read.delete'))
            ->action(function (): void {
                try {
                    $outcome = app(ProcedureRemover::class)->remove($this->record(), auth()->user());
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                } catch (AuthorizationException|ProceduresNotEnabledException) {
                    Notification::make()->danger()->title(__('procedures::procedures.remover.not-allowed'))->send();

                    return;
                }

                Notification::make()->success()
                    ->title(__('procedures::procedures.read.'.($outcome === 'archived' ? 'archived-done' : 'deleted-done')))
                    ->send();

                $this->redirect($this->libraryUrl());
            });
    }

    /**
     * "Mark as still correct" (Task 7, D-SOP-7), for the owner or an editor
     * of a published procedure; ProcedureChecks repeats both checks.
     */
    public function markCheckedAction(): Action
    {
        return Action::make('markChecked')
            ->label(__('procedures::checks-and-notes.checks.mark'))
            ->icon('heroicon-o-check-badge')
            ->color('gray')
            ->visible(fn (): bool => $this->source() === 'version'
                && $this->record()->isPublished()
                && ProcedureChecks::mayMarkChecked(auth()->user(), $this->record()))
            ->requiresConfirmation()
            ->modalHeading(__('procedures::checks-and-notes.checks.mark-heading'))
            ->modalDescription(__('procedures::checks-and-notes.checks.mark-description'))
            ->action(function (): void {
                try {
                    app(ProcedureChecks::class)->markChecked($this->record(), auth()->user());
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                } catch (AuthorizationException|ProceduresNotEnabledException) {
                    Notification::make()->danger()->title(__('procedures::checks-and-notes.checks.not-allowed'))->send();

                    return;
                }

                Notification::make()->success()->title(__('procedures::checks-and-notes.checks.marked'))->send();

                $this->redirect($this->previewUrl(false));
            });
    }

    /**
     * Where this person stands with the procedure for their training
     * (Task 8, D-SOP-9): 'confirm' when it is in one of their tracks and the
     * published version still needs their read, 'read' when it does not,
     * null when it is in none of their tracks or this is a draft preview.
     */
    public function trainingState(): ?string
    {
        return once(function (): ?string {
            $user = auth()->user();
            $record = $this->record();

            if (! $user instanceof User || $this->source() !== 'version' || ! $record->isPublished()) {
                return null;
            }

            $training = app(Training::class);

            if (! $training->isAssigned($user, $record)) {
                return null;
            }

            return $training->hasRead($user, $record) ? 'read' : 'confirm';
        });
    }

    /**
     * "I have read this" at the end of the procedure (Task 8). Training
     * repeats every check: the module, reading in that company, published,
     * and the procedure in one of the person's tracks.
     */
    public function confirmReadAction(): Action
    {
        return Action::make('confirmRead')
            ->label(__('procedures::training.read.confirm'))
            ->icon('heroicon-o-check-circle')
            ->visible(fn (): bool => $this->trainingState() === 'confirm')
            ->action(function (): void {
                try {
                    app(Training::class)->confirmRead($this->record(), auth()->user(), (int) $this->shownVersion);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    // Open the page again, so the person reads the version
                    // that is current now and can confirm that one.
                    $this->redirect($this->previewUrl(false));

                    return;
                } catch (AuthorizationException|ProceduresNotEnabledException) {
                    Notification::make()->danger()->title(__('procedures::training.errors.not-in-track'))->send();

                    return;
                }

                Notification::make()->success()->title(__('procedures::training.read.confirmed'))->send();

                $this->redirect($this->previewUrl(false));
            });
    }

    /**
     * "Add a note" on a step (Task 7, D-SOP-8): anyone who may read this
     * procedure. The step is named by its number on the page and resolved
     * here to the step row; FieldNotes checks again that the row belongs to
     * this procedure. A step the draft has since removed gets a note on the
     * procedure itself rather than losing what the person learnt.
     */
    public function addNoteAction(): Action
    {
        return Action::make('addNote')
            ->label(__('procedures::checks-and-notes.notes.add'))
            ->icon('heroicon-o-chat-bubble-bottom-center-text')
            ->link()
            ->size('sm')
            // FieldNotes refuses an archived procedure; do not offer it.
            ->visible(fn (): bool => $this->record()->state !== ProcedureState::ARCHIVED)
            ->modalHeading(__('procedures::checks-and-notes.notes.add-heading'))
            ->modalDescription(__('procedures::checks-and-notes.notes.add-description'))
            ->modalSubmitActionLabel(__('procedures::checks-and-notes.notes.send'))
            ->schema([
                Textarea::make('body')
                    ->label(__('procedures::checks-and-notes.notes.body'))
                    ->rows(4)
                    ->required()
                    ->maxLength(FieldNotes::MAX_BODY),
                FileUpload::make('photo')
                    ->label(__('procedures::checks-and-notes.notes.photo'))
                    ->image()
                    ->storeFiles(false)
                    ->maxSize(ProcedureFiles::PHOTO_MAX_KB),
            ])
            ->action(function (array $data, array $arguments): void {
                $number = (int) ($arguments['step'] ?? 0);
                $stepId = collect($this->document()['steps'])->firstWhere('number', $number)['id'] ?? null;

                $step = $stepId !== null
                    ? Step::withoutGlobalScopes()
                        ->where('procedure_id', $this->record()->getKey())
                        ->where('company_id', $this->record()->company_id)
                        ->find($stepId)
                    : null;

                $photo = is_array($data['photo'] ?? null) ? reset($data['photo']) : ($data['photo'] ?? null);

                try {
                    app(FieldNotes::class)->add(
                        $this->record(),
                        $step,
                        (string) ($data['body'] ?? ''),
                        $photo instanceof UploadedFile ? $photo : null,
                        auth()->user(),
                    );
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                } catch (AuthorizationException|ProceduresNotEnabledException) {
                    Notification::make()->danger()->title(__('procedures::checks-and-notes.notes.not-allowed'))->send();

                    return;
                }

                Notification::make()->success()->title(__('procedures::checks-and-notes.notes.sent'))->send();
            });
    }

    /**
     * Open field notes of this procedure, for its editors only.
     *
     * @return EloquentCollection<int, FieldNote>
     */
    public function openNotes(): EloquentCollection
    {
        return app(FieldNotes::class)->openFor($this->record(), auth()->user());
    }

    /**
     * The step number a note is about on the page shown, or null when the
     * step is not on it (removed since, or a procedure-level note).
     */
    public function noteStepNumber(FieldNote $note): ?int
    {
        if ($note->step_id === null) {
            return null;
        }

        return collect($this->document()['steps'])->firstWhere('id', (int) $note->step_id)['number'] ?? null;
    }

    public function notePhotoUrl(FieldNote $note): ?string
    {
        return filled($note->photo_path) ? route('procedures.note-photo', ['note' => $note->getKey()]) : null;
    }

    /**
     * "Add to the steps": marks the note used and opens the editor. The note
     * is looked up among this procedure's notes only; FieldNotes repeats the
     * editor check.
     */
    public function useNoteAction(): Action
    {
        return Action::make('useNote')
            ->label(__('procedures::checks-and-notes.notes.use'))
            ->link()
            ->size('sm')
            ->visible(fn (): bool => $this->isEditor())
            ->action(fn (array $arguments) => $this->handleNote((int) ($arguments['note'] ?? 0), used: true));
    }

    public function dismissNoteAction(): Action
    {
        return Action::make('dismissNote')
            ->label(__('procedures::checks-and-notes.notes.dismiss'))
            ->link()
            ->color('gray')
            ->size('sm')
            ->visible(fn (): bool => $this->isEditor())
            ->requiresConfirmation()
            ->modalHeading(__('procedures::checks-and-notes.notes.dismiss-heading'))
            ->action(fn (array $arguments) => $this->handleNote((int) ($arguments['note'] ?? 0), used: false));
    }

    protected function handleNote(int $noteId, bool $used): void
    {
        $note = FieldNote::withoutGlobalScopes()
            ->where('procedure_id', $this->record()->getKey())
            ->where('company_id', $this->record()->company_id)
            ->find($noteId);

        if (! $note) {
            Notification::make()->danger()->title(__('procedures::checks-and-notes.notes.not-found'))->send();

            return;
        }

        try {
            $used
                ? app(FieldNotes::class)->markUsed($note, auth()->user())
                : app(FieldNotes::class)->dismiss($note, auth()->user());
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            return;
        } catch (AuthorizationException|ProceduresNotEnabledException) {
            Notification::make()->danger()->title(__('procedures::checks-and-notes.notes.not-editor'))->send();

            return;
        }

        if ($used) {
            $this->redirect(ProcedureResource::getUrl('edit', ['record' => $this->record()->getKey()]));

            return;
        }

        Notification::make()->success()->title(__('procedures::checks-and-notes.notes.dismissed'))->send();
    }

    public function restoreAction(): Action
    {
        return Action::make('restore')
            ->label(__('procedures::procedures.read.restore'))
            ->link()
            ->size('sm')
            ->visible(fn (): bool => $this->isEditor())
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => __('procedures::procedures.read.restore-heading', ['number' => (int) ($this->versions()->firstWhere('id', (int) ($arguments['version'] ?? 0))?->number)]))
            ->modalDescription(__('procedures::procedures.read.restore-description'))
            ->action(function (array $arguments): void {
                // Only a version of this procedure, whatever id was sent.
                $version = Version::withoutGlobalScopes()
                    ->where('procedure_id', $this->record()->getKey())
                    ->whereKey((int) ($arguments['version'] ?? 0))
                    ->first();

                if (! $version) {
                    Notification::make()->danger()->title(__('procedures::procedures.versions.not-found'))->send();

                    return;
                }

                try {
                    app(Publisher::class)->restore($version, auth()->user());
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                } catch (AuthorizationException|ProceduresNotEnabledException) {
                    Notification::make()->danger()->title(__('procedures::procedures.writer.not-allowed'))->send();

                    return;
                }

                Notification::make()->success()
                    ->title(__('procedures::procedures.read.restored', ['number' => $version->number]))
                    ->send();

                $this->redirect($this->previewUrl(true));
            });
    }
}
