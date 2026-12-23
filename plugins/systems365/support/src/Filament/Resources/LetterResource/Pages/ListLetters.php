<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Models\Letter;

class ListLetters extends ListRecords
{
    protected static string $resource = LetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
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

    public function getTabs(): array
    {
        return [
            'letters' => Tab::make(__('support::letters.tabs.letters'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_template', false)),
            'templates' => Tab::make(__('support::letters.tabs.templates'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_template', true)),
        ];
    }
}
