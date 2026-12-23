<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Services\LetterWriter;

class CreateLetter extends CreateRecord
{
    protected static string $resource = LetterResource::class;

    /** A template or a letter; chosen by the link, fixed once the page opens. */
    #[Url(as: 'template')]
    #[Locked]
    public bool $isTemplate = false;

    public function getTitle(): string
    {
        return $this->isTemplate ? __('support::letters.actions.new-template') : __('support::letters.actions.new-letter');
    }

    /**
     * Saved only through LetterWriter: it numbers letters and asks the
     * policy again in the current company.
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(LetterWriter::class)->create($data, $this->isTemplate);
    }

    protected function getRedirectUrl(): string
    {
        return LetterResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
