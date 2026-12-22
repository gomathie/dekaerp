<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources;

use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\DifferenceResource\Pages\ManageDifferences;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Services\DifferenceDecisions;

/** The factory's differences list and the manager's decision (plan 13 §6.7, GF-9). */
class DifferenceResource extends Resource
{
    protected static ?string $model = Difference::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static ?int $navigationSort = 6;

    protected static ?string $cluster = WaterFactory::class;

    protected static ?string $slug = 'differences';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/difference';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Difference::query()->where('state', DifferenceState::OPEN)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__(static::$lang.'.columns.opened'))->dateTime()->sortable(),
                TextColumn::make('kind')->label(__(static::$lang.'.columns.kind'))->badge(),
                TextColumn::make('quantity')->label(__(static::$lang.'.columns.quantity'))->numeric(0)->placeholder('—'),
                TextColumn::make('amount')->label(__(static::$lang.'.columns.amount'))->numeric(2)->placeholder('—'),
                TextColumn::make('state')->label(__(static::$lang.'.columns.state'))->badge(),
                TextColumn::make('decidedBy.name')->label(__(static::$lang.'.columns.decided-by'))->placeholder('—'),
                TextColumn::make('chargedUser.name')->label(__(static::$lang.'.columns.charged'))->placeholder('—'),
                TextColumn::make('decision_reason')->label(__(static::$lang.'.columns.reason'))->limit(40)->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label(__(static::$lang.'.columns.state'))
                    ->options(DifferenceState::class)
                    ->default(DifferenceState::OPEN->value),
                SelectFilter::make('kind')
                    ->label(__(static::$lang.'.columns.kind'))
                    ->options(DifferenceKind::class),
            ])
            ->recordActions([
                Action::make('decide')
                    ->label(__(static::$lang.'.actions.decide.label'))
                    ->icon('heroicon-o-check-badge')
                    ->visible(fn (Difference $record): bool => $record->state === DifferenceState::OPEN
                        && (auth()->user()?->can('decide', $record) ?? false))
                    ->schema(fn (Difference $record): array => [
                        Radio::make('decision')
                            ->label(__(static::$lang.'.actions.decide.decision'))
                            ->options(array_filter([
                                DifferenceDecisions::WRITE_OFF => __(static::$lang.'.actions.decide.write-off'),
                                // A surplus is never charged to anyone.
                                DifferenceDecisions::CHARGE => in_array($record->kind, [DifferenceKind::BAGS_OVER, DifferenceKind::WATER_OVER], true)
                                    ? null
                                    : __(static::$lang.'.actions.decide.charge'),
                            ]))
                            ->default(DifferenceDecisions::WRITE_OFF)
                            ->live()
                            ->required(),
                        Select::make('charged_user_id')
                            ->label(__(static::$lang.'.actions.decide.person'))
                            ->options(fn (): array => static::people())
                            ->searchable()
                            ->visible(fn ($get): bool => $get('decision') === DifferenceDecisions::CHARGE),
                        Textarea::make('reason')->label(__(static::$lang.'.columns.reason'))->required()->maxLength(1000),
                    ])
                    ->action(function (Difference $record, array $data, Action $action): void {
                        try {
                            app(DifferenceDecisions::class)->decide($record, $data['decision'], (string) $data['reason'], isset($data['charged_user_id']) ? (int) $data['charged_user_id'] : null);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                            $action->halt();

                            return;
                        }

                        Notification::make()->success()->title(__(static::$lang.'.actions.decide.notification'))->send();
                    }),
            ]);
    }

    /**
     * Active members of the current company only; the service checks again.
     *
     * @return array<int, string>
     */
    protected static function people(): array
    {
        $companyId = app(CompanyContext::class)->currentId();

        if (! $companyId) {
            return [];
        }

        return User::query()
            ->whereIn('id', app(SeatCapacityService::class)->activeMembersQuery($companyId)->select('users.id'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDifferences::route('/'),
        ];
    }
}
