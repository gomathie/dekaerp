<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages\Concerns\SavesThroughWriter;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\StepPhoto;
use Systems365\Procedure\Models\Tag;
use Systems365\Procedure\Services\ProcedureFiles;

/**
 * Edits the draft columns only. Readers keep seeing the published version
 * until someone publishes again (D-SOP-4).
 */
class EditProcedure extends EditRecord
{
    use SavesThroughWriter;

    protected static string $resource = ProcedureResource::class;

    public function getTitle(): string
    {
        return __('procedures::procedures.editor.edit-title');
    }

    /**
     * Steps, photos, tags and products are read past the scopes, by this
     * procedure's key and company: the ownership scope must not drop a step
     * another editor wrote, or saving would delete it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Procedure $record */
        $record = $this->getRecord();
        $companyId = (int) $record->company_id;

        $steps = Step::withoutGlobalScopes()
            ->where('procedure_id', $record->getKey())
            ->where('company_id', $companyId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'title', 'body', 'command']);

        $photos = StepPhoto::withoutGlobalScopes()
            ->whereIn('step_id', $steps->modelKeys())
            ->where('company_id', $companyId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['step_id', 'path', 'caption'])
            ->groupBy('step_id');

        $data['steps'] = $steps->map(fn (Step $step): array => [
            'id'      => $step->id,
            'title'   => $step->title,
            'body'    => $step->body,
            'command' => $step->command,
            'photos'  => ($photos->get($step->id) ?? collect())
                ->map(fn (StepPhoto $photo): array => ['path' => $photo->path, 'caption' => $photo->caption])
                ->values()
                ->all(),
        ])->all();

        $data['tags'] = Tag::withoutGlobalScopes()
            ->join('procedures_procedure_tag', 'procedures_procedure_tag.tag_id', '=', 'procedures_tags.id')
            ->where('procedures_procedure_tag.procedure_id', $record->getKey())
            ->where('procedures_tags.company_id', $companyId)
            ->orderBy('procedures_tags.name')
            ->pluck('procedures_tags.name')
            ->all();

        $data['product_ids'] = $record->products()->withoutGlobalScopes()
            ->pluck('products_products.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Procedure $record */
        return $this->saveThroughWriter($record, $data);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('procedures::procedures.editor.saved');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label(__('procedures::procedures.editor.preview'))
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn (): string => ReadProcedure::getUrl(['procedure' => $this->getRecord()->getKey(), 'draft' => 1])),

            // Files go through ProcedureFiles::attach(), which reads the
            // content, names the file itself and repeats the editor check.
            Action::make('attach')
                ->label(__('procedures::procedures.editor.attach'))
                ->icon('heroicon-o-paper-clip')
                ->color('gray')
                ->schema([
                    FileUpload::make('file')
                        ->label(__('procedures::procedures.editor.file'))
                        ->helperText(__('procedures::procedures.editor.file-helper'))
                        ->storeFiles(false)
                        ->maxSize(ProcedureFiles::ATTACHMENT_MAX_KB)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $file = is_array($data['file'] ?? null) ? reset($data['file']) : ($data['file'] ?? null);

                    if (! $file instanceof UploadedFile) {
                        return;
                    }

                    try {
                        ProcedureFiles::attach($this->getRecord(), $file, auth()->user());
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                        return;
                    } catch (AuthorizationException|ProceduresNotEnabledException) {
                        Notification::make()->danger()->title(__('procedures::procedures.writer.not-allowed'))->send();

                        return;
                    }

                    Notification::make()->success()->title(__('procedures::procedures.editor.attached'))->send();
                }),
        ];
    }
}
