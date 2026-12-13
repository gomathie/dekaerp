<?php

namespace Systems365\Assistant\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Assistant\Models\SavedAnswer;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Support\Enums\GuideAudience;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;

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
                        $answer->forceFill(['created_by_id' => auth()->id(), 'updated_by_id' => auth()->id()])->save();

                        Notification::make()->success()->title(__('assistant::assistant.saved.saved'))->send();
                    }),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label(__('assistant::assistant.saved.actions.edit'))
                    ->icon('heroicon-o-pencil-square')
                    ->schema(static::formSchema())
                    ->fillForm(fn (SavedAnswer $record): array => $record->only(['question', 'phrases', 'answer', 'locale', 'audience', 'is_active']))
                    ->action(function (SavedAnswer $record, array $data): void {
                        abort_unless(static::canAccess(), 403);

                        $record->fill(static::clean($data));
                        $record->forceFill(['updated_by_id' => auth()->id()])->save();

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
            ->defaultSort('question')
            ->emptyStateHeading(__('assistant::assistant.saved.empty'))
            ->emptyStateDescription(__('assistant::assistant.saved.empty-description'));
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
