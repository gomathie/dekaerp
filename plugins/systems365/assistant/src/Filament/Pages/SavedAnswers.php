<?php

namespace Systems365\Assistant\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Systems365\Assistant\Jobs\PrepareSavedAnswer;
use Systems365\Assistant\Models\SavedAnswer;
use Systems365\Assistant\Services\ProviderChain;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\GuideAudience;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Services\GuideLibrary;

/**
 * Written answers Deka AI gives when no AI service can answer (user,
 * 2026-12-14). Platform-wide, so only an active Super Admin writes them, as
 * on the Usage page; every action repeats canAccess(), because a Livewire
 * call can be sent without the button.
 */
class SavedAnswers extends Page implements HasTable
{
    use ChecksPagePermission;
    use HasPageShield;
    use InteractsWithTable;

    protected const LOCALES = ['en', 'ar', 'es', 'fr', 'pt_BR', 'ru', 'sw'];

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $slug = 'assistant/saved-answers';

    protected static ?string $cluster = Settings::class;

    protected static ?int $navigationSort = 42;

    protected string $view = 'assistant::filament.pages.saved-answers';

    /**
     * Replaces HasPageShield's canAccess(), so the page permission is checked
     * here too (see ChecksPagePermission).
     */
    public static function canAccess(): bool
    {
        return AssistantAccess::isPlatformAdmin(auth()->user()) && static::hasPagePermission();
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_assistant_saved_answers';
    }

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return __('assistant::assistant.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('assistant::assistant.saved.title');
    }

    public function getTitle(): string
    {
        return __('assistant::assistant.saved.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => SavedAnswer::query())
            ->columns([
                TextColumn::make('question')
                    ->label(__('assistant::assistant.saved.fields.question'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('origin')
                    ->label(__('assistant::assistant.saved.fields.origin'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => __('assistant::assistant.saved.origins.'.($state ?: SavedAnswer::ORIGIN_WRITTEN))),
                TextColumn::make('locale')
                    ->label(__('assistant::assistant.saved.fields.locale'))
                    ->badge(),
                TextColumn::make('audience')
                    ->label(__('assistant::assistant.saved.fields.audience'))
                    ->formatStateUsing(fn (?string $state): string => GuideAudience::tryFromValue($state)?->getLabel() ?? (string) $state),
                IconColumn::make('is_active')
                    ->label(__('assistant::assistant.saved.fields.active'))
                    ->boolean(),
                TextColumn::make('times_used')
                    ->label(__('assistant::assistant.saved.fields.used'))
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('origin')
                    ->label(__('assistant::assistant.saved.fields.origin'))
                    ->options(collect([SavedAnswer::ORIGIN_WRITTEN, SavedAnswer::ORIGIN_PREPARED, SavedAnswer::ORIGIN_LEARNED])
                        ->mapWithKeys(fn (string $origin): array => [$origin => __('assistant::assistant.saved.origins.'.$origin)])
                        ->all()),
                TernaryFilter::make('is_active')
                    ->label(__('assistant::assistant.saved.fields.active')),
            ])
            ->headerActions([
                Action::make('create')
                    ->label(__('assistant::assistant.saved.actions.create'))
                    ->icon('heroicon-o-plus')
                    ->schema(static::formSchema())
                    ->fillForm(['locale' => 'en', 'audience' => GuideAudience::default()->value, 'is_active' => true])
                    ->action(function (array $data): void {
                        abort_unless(static::canAccess(), 403);

                        $answer = new SavedAnswer;
                        $answer->fill(static::clean($data));
                        $answer->forceFill(['created_by_id' => auth()->id()]);
                        $answer->markReviewedBy(auth()->user());
                        $answer->save();

                        Notification::make()->success()->title(__('assistant::assistant.saved.saved'))->send();
                    }),
                Action::make('prepare')
                    ->label(__('assistant::assistant.saved.actions.prepare'))
                    ->icon('heroicon-o-sparkles')
                    ->color('gray')
                    ->visible(fn (): bool => ProviderChain::isAvailable())
                    ->modalDescription(__('assistant::assistant.saved.actions.prepare-description'))
                    ->schema([
                        Select::make('locale')
                            ->label(__('assistant::assistant.saved.fields.locale'))
                            ->options(array_combine(static::LOCALES, static::LOCALES))
                            ->default('en')
                            ->required()
                            ->in(static::LOCALES),
                    ])
                    ->action(function (array $data): void {
                        abort_unless(static::canAccess() && ProviderChain::isAvailable(), 403);

                        $locale = (string) ($data['locale'] ?? '');
                        abort_unless(in_array($locale, static::LOCALES, true), 422);

                        $queued = static::prepare($locale, auth()->user());

                        Notification::make()->success()
                            ->title(__('assistant::assistant.saved.actions.prepare-queued', ['count' => $queued]))
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('turn-on')
                    ->label(__('assistant::assistant.saved.actions.turn-on'))
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (SavedAnswer $record): bool => ! $record->is_active)
                    ->requiresConfirmation()
                    ->modalDescription(fn (SavedAnswer $record): ?string => static::reviewWarning($record))
                    ->action(function (SavedAnswer $record): void {
                        abort_unless(static::canAccess(), 403);

                        static::turnOn($record);
                    }),
                Action::make('edit')
                    ->label(__('assistant::assistant.saved.actions.edit'))
                    ->icon('heroicon-o-pencil-square')
                    ->modalDescription(fn (SavedAnswer $record): ?string => static::reviewWarning($record))
                    ->schema(static::formSchema())
                    ->fillForm(fn (SavedAnswer $record): array => $record->only(['question', 'phrases', 'answer', 'locale', 'audience', 'is_active']))
                    ->action(function (SavedAnswer $record, array $data): void {
                        abort_unless(static::canAccess(), 403);

                        // Saving it is reading it: the draft no longer
                        // follows the person's conversation.
                        $record->fill(static::clean($data));
                        $record->markReviewedBy(auth()->user());
                        $record->save();

                        Notification::make()->success()->title(__('assistant::assistant.saved.saved'))->send();
                    }),
                Action::make('delete')
                    ->label(__('assistant::assistant.saved.actions.delete'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (SavedAnswer $record): void {
                        abort_unless(static::canAccess(), 403);

                        $record->delete();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('turn-on-selected')
                    ->label(__('assistant::assistant.saved.actions.turn-on'))
                    ->icon('heroicon-o-check')
                    ->requiresConfirmation()
                    ->modalDescription(__('assistant::assistant.saved.actions.turn-on-many'))
                    ->action(function (Collection $records): void {
                        abort_unless(static::canAccess(), 403);

                        $records->each(fn (SavedAnswer $record) => static::turnOn($record, notify: false));

                        Notification::make()->success()->title(__('assistant::assistant.saved.saved'))->send();
                    }),
            ])
            ->defaultSort('question')
            ->emptyStateHeading(__('assistant::assistant.saved.empty'))
            ->emptyStateDescription(__('assistant::assistant.saved.empty-description'));
    }

    /**
     * Queues one PrepareSavedAnswer per guide article in this language that
     * has no prepared answer yet. Returns how many were queued.
     */
    public static function prepare(string $locale, User $user): int
    {
        $done = SavedAnswer::query()
            ->where('locale', $locale)
            ->whereNotNull('article_id')
            ->pluck('article_id')
            ->all();

        $queued = 0;

        foreach (app(GuideLibrary::class)->visible() as $category) {
            foreach ($category['items'] ?? [] as $article) {
                $articleId = (string) ($article['id'] ?? '');

                if ($articleId === '' || in_array($articleId, $done, true)) {
                    continue;
                }

                PrepareSavedAnswer::dispatch($articleId, $locale, (int) $user->getKey());
                $queued++;
            }
        }

        return $queued;
    }

    protected static function turnOn(SavedAnswer $record, bool $notify = true): void
    {
        $record->forceFill(['is_active' => true]);
        $record->markReviewedBy(auth()->user());
        $record->save();

        if ($notify) {
            Notification::make()->success()->title(__('assistant::assistant.saved.saved'))->send();
        }
    }

    /**
     * A learned draft holds a person's own words: ask the reviewer to take
     * out anything about them or their company before everyone gets it.
     */
    protected static function reviewWarning(SavedAnswer $record): ?string
    {
        return match ($record->origin) {
            SavedAnswer::ORIGIN_LEARNED  => __('assistant::assistant.saved.review.learned'),
            SavedAnswer::ORIGIN_PREPARED => __('assistant::assistant.saved.review.prepared'),
            default                      => null,
        };
    }

    /**
     * @return array<int, mixed>
     */
    protected static function formSchema(): array
    {
        return [
            TextInput::make('question')
                ->label(__('assistant::assistant.saved.fields.question'))
                ->required()
                ->maxLength(300),
            Textarea::make('phrases')
                ->label(__('assistant::assistant.saved.fields.phrases'))
                ->helperText(__('assistant::assistant.saved.fields.phrases-help'))
                ->rows(3)
                ->maxLength(2000),
            Textarea::make('answer')
                ->label(__('assistant::assistant.saved.fields.answer'))
                ->helperText(__('assistant::assistant.saved.fields.answer-help'))
                ->required()
                ->rows(8)
                ->maxLength(4000),
            Select::make('locale')
                ->label(__('assistant::assistant.saved.fields.locale'))
                ->options(array_combine(static::LOCALES, static::LOCALES))
                ->required()
                ->in(static::LOCALES),
            Select::make('audience')
                ->label(__('assistant::assistant.saved.fields.audience'))
                ->helperText(__('assistant::assistant.saved.fields.audience-help'))
                ->options(collect(GuideAudience::cases())->mapWithKeys(fn (GuideAudience $audience): array => [$audience->value => $audience->getLabel()])->all())
                ->required()
                ->in(array_map(fn (GuideAudience $audience): string => $audience->value, GuideAudience::cases())),
            Toggle::make('is_active')
                ->label(__('assistant::assistant.saved.fields.active'))
                ->default(true),
        ];
    }

    /**
     * Only the form's own fields, checked again: the values arrive from the
     * browser, and an unknown language or audience would make an answer
     * reach no one, or the wrong people.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected static function clean(array $data): array
    {
        $audience = GuideAudience::tryFromValue($data['audience'] ?? null);
        $locale = (string) ($data['locale'] ?? '');

        abort_unless($audience && in_array($locale, static::LOCALES, true), 422);

        return [
            'question'  => trim(mb_substr((string) ($data['question'] ?? ''), 0, 300)),
            'phrases'   => filled($data['phrases'] ?? null) ? trim(mb_substr((string) $data['phrases'], 0, 2000)) : null,
            'answer'    => trim(mb_substr((string) ($data['answer'] ?? ''), 0, 4000)),
            'locale'    => $locale,
            'audience'  => $audience->value,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }
}
