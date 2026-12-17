<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Lot;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Services\BatchReleaseService;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Held lots waiting for QC. canAccess() replaces HasPageShield's, so the
 * page permission is checked explicitly. Decisions go through
 * BatchReleaseService, which repeats the release ability.
 */
class BatchRelease extends Page implements HasTable
{
    use ChecksPagePermission;
    use HasPageShield;
    use InteractsWithTable;

    protected static ?string $cluster = WaterFactory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'batch-release';

    protected string $view = 'water-factory::filament.clusters.water-factory.pages.batch-release';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/pages/batch-release';

    public static function canAccess(): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && static::hasPagePermission();
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_water_factory_batch_release';
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->heldLots())
            ->columns([
                TextColumn::make('name')->label(__(static::$lang.'.columns.lot'))->searchable(),
                TextColumn::make('product.name')->label(__(static::$lang.'.columns.product'))->placeholder('—'),
                TextColumn::make('quality_state')->label(__(static::$lang.'.columns.state'))->badge(),
                TextColumn::make('maker_flag')
                    ->label(__(static::$lang.'.columns.released-by-maker'))
                    ->state(fn (Lot $record): string => app(BatchReleaseService::class)->releasedByMaker($record)
                        ? __(static::$lang.'.yes')
                        : '—'),
            ])
            ->recordActions([
                $this->releaseAction(),
                $this->rejectAction(),
                $this->holdAgainAction(),
            ]);
    }

    protected function heldLots(): Builder
    {
        $companyId = app(CompanyContext::class)->currentId();

        return Lot::query()
            ->with('product')
            ->where('quality_state', LotQualityState::HELD)
            ->when($companyId, fn (Builder $query) => $query->where('company_id', $companyId));
    }

    protected function releaseAction(): Action
    {
        return Action::make('release')
            ->label(__(static::$lang.'.actions.release'))
            ->schema($this->checkFields())
            ->action(function (Lot $record, array $data): void {
                abort_unless(static::canAccess(), 403);

                try {
                    app(BatchReleaseService::class)->release($record, $this->checksFrom($data));
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                }

                Notification::make()->success()->title(__(static::$lang.'.notifications.released'))->send();
            });
    }

    protected function rejectAction(): Action
    {
        return Action::make('reject')
            ->label(__(static::$lang.'.actions.reject'))
            ->color('danger')
            ->schema([
                ...$this->checkFields(),
                Textarea::make('reason')->label(__(static::$lang.'.fields.reason'))->required(),
            ])
            ->action(function (Lot $record, array $data): void {
                abort_unless(static::canAccess(), 403);

                try {
                    app(BatchReleaseService::class)->reject($record, $this->checksFrom($data), (string) $data['reason']);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                }

                Notification::make()->success()->title(__(static::$lang.'.notifications.rejected'))->send();
            });
    }

    protected function holdAgainAction(): Action
    {
        return Action::make('holdAgain')
            ->label(__(static::$lang.'.actions.hold-again'))
            ->schema([
                Textarea::make('reason')->label(__(static::$lang.'.fields.reason'))->required(),
            ])
            ->action(function (Lot $record, array $data): void {
                abort_unless(static::canAccess(), 403);

                try {
                    app(BatchReleaseService::class)->holdAgain($record, (string) $data['reason']);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    return;
                }

                Notification::make()->success()->title(__(static::$lang.'.notifications.held'))->send();
            });
    }

    /**
     * @return array<int, mixed>
     */
    protected function checkFields(): array
    {
        $companyId = app(CompanyContext::class)->currentId();
        $items = $companyId ? CompanySetting::forCompany($companyId)->checklistItems() : CompanySetting::DEFAULT_CHECKLIST;
        $fields = [];

        foreach ($items as $key) {
            $fields[] = TextInput::make('result_'.$key)->label(__('water-factory::checklist.'.$key));
            $fields[] = Checkbox::make('passed_'.$key)->label(__(static::$lang.'.fields.passed'));
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array{result?: string, passed?: bool}>
     */
    protected function checksFrom(array $data): array
    {
        $companyId = app(CompanyContext::class)->currentId();
        $items = $companyId ? CompanySetting::forCompany($companyId)->checklistItems() : CompanySetting::DEFAULT_CHECKLIST;
        $checks = [];

        foreach ($items as $key) {
            $checks[$key] = [
                'result' => $data['result_'.$key] ?? null,
                'passed' => (bool) ($data['passed_'.$key] ?? false),
            ];
        }

        return $checks;
    }
}
