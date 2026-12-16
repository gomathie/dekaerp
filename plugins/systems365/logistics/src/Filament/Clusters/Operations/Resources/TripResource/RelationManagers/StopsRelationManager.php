<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\RelationManagers;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Routing\RoutingSettings;
use Systems365\Logistics\Services\RoutePlanner;

/**
 * The trip's route: stop order, locks, leg distances and ETAs (WP-18).
 *
 * Every button goes through RoutePlanner, which authorises and enforces the
 * order rules again; the visible() checks here only keep the screen honest.
 */
class StopsRelationManager extends RelationManager
{
    protected static string $relationship = 'stops';

    protected static string $lang = 'logistics::routing';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(static::$lang.'.relation.title');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->reorder()
                ->orderBy('sequence')
                ->orderBy('id')
                ->with('shipment:id,name,origin_label,destination_label'))
            ->paginated(false)
            ->description(fn (): ?HtmlString => $this->geoapifyCredit())
            ->columns([
                TextColumn::make('sequence')
                    ->label(__(static::$lang.'.relation.columns.sequence')),

                TextColumn::make('type')
                    ->label(__(static::$lang.'.relation.columns.type'))
                    ->badge(),

                TextColumn::make('shipment.name')
                    ->label(__(static::$lang.'.relation.columns.shipment')),

                TextColumn::make('place')
                    ->label(__(static::$lang.'.relation.columns.place'))
                    ->state(fn (Stop $record): ?string => $record->type === StopType::PICKUP
                        ? $record->shipment?->origin_label
                        : $record->shipment?->destination_label)
                    ->placeholder('—')
                    ->visibleFrom('md'),

                TextColumn::make('distance_km')
                    ->label(__(static::$lang.'.relation.columns.distance'))
                    ->numeric(2)
                    ->suffix(' km')
                    ->placeholder('—'),

                TextColumn::make('planned_arrival_at')
                    ->label(__(static::$lang.'.relation.columns.eta'))
                    ->dateTime()
                    ->placeholder('—')
                    ->visibleFrom('sm'),

                IconColumn::make('is_locked')
                    ->label(__(static::$lang.'.relation.columns.locked'))
                    ->boolean()
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-lock-open'),

                TextColumn::make('state')
                    ->label(__(static::$lang.'.relation.columns.state'))
                    ->badge()
                    ->visibleFrom('lg'),
            ])
            ->headerActions([
                $this->planAction('planRoute', false, 'heroicon-o-map'),
                $this->planAction('optimiseRoute', true, 'heroicon-o-arrows-right-left'),
            ])
            ->recordActions([
                $this->stopAction('moveUp', 'heroicon-o-arrow-up', fn (RoutePlanner $planner, Stop $stop) => $planner->move($stop, -1)),
                $this->stopAction('moveDown', 'heroicon-o-arrow-down', fn (RoutePlanner $planner, Stop $stop) => $planner->move($stop, 1)),
                $this->stopAction('lock', 'heroicon-o-lock-closed', fn (RoutePlanner $planner, Stop $stop) => $planner->setLocked($stop, true))
                    ->visible(fn (Stop $record): bool => ! $record->is_locked && $this->mayEdit()),
                $this->stopAction('unlock', 'heroicon-o-lock-open', fn (RoutePlanner $planner, Stop $stop) => $planner->setLocked($stop, false))
                    ->visible(fn (Stop $record): bool => $record->is_locked && $this->mayEdit()),
                Action::make('editLeg')
                    ->label(__(static::$lang.'.actions.editLeg.label'))
                    ->icon('heroicon-o-pencil-square')
                    ->visible(fn (): bool => $this->mayEdit())
                    ->fillForm(fn (Stop $record): array => [
                        'distance_km' => $record->distance_km,
                        'latitude'    => $record->latitude,
                        'longitude'   => $record->longitude,
                    ])
                    ->schema([
                        TextInput::make('distance_km')
                            ->label(__(static::$lang.'.actions.editLeg.distance'))
                            ->helperText(__(static::$lang.'.actions.editLeg.distance-help'))
                            ->numeric()
                            ->minValue(0)
                            ->suffix('km'),
                        TextInput::make('latitude')
                            ->label(__(static::$lang.'.actions.editLeg.latitude'))
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90),
                        TextInput::make('longitude')
                            ->label(__(static::$lang.'.actions.editLeg.longitude'))
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180),
                    ])
                    ->action(function (Stop $record, array $data): void {
                        $this->run(fn (RoutePlanner $planner) => $planner->setLeg(
                            $record,
                            filled($data['distance_km'] ?? null) ? (float) $data['distance_km'] : null,
                            filled($data['latitude'] ?? null) ? (float) $data['latitude'] : null,
                            filled($data['longitude'] ?? null) ? (float) $data['longitude'] : null,
                        ), 'editLeg');
                    }),
            ]);
    }

    protected function planAction(string $name, bool $optimise, string $icon): Action
    {
        return Action::make($name)
            ->label(__(static::$lang.'.actions.'.$name.'.label'))
            ->icon($icon)
            ->requiresConfirmation()
            ->modalHeading(__(static::$lang.'.actions.'.$name.'.heading'))
            ->modalDescription(__(static::$lang.'.actions.'.$name.'.description'))
            ->visible(fn (): bool => $this->mayEdit()
                && RoutingSettings::sourceFor((int) $this->getOwnerRecord()->company_id) !== RoutingSource::MANUAL)
            ->action(function () use ($name, $optimise): void {
                /** @var Trip $trip */
                $trip = $this->getOwnerRecord();

                $this->run(fn (RoutePlanner $planner) => $planner->plan($trip, $optimise), $name);
            });
    }

    /**
     * Geoapify's terms: OpenStreetMap is always credited, and the free plan
     * needs a visible "Powered by Geoapify" link near the results. Shown
     * while the company plans with Geoapify, and on a trip planned by it.
     * Brand names and the OpenStreetMap credit are not translated.
     */
    protected function geoapifyCredit(): ?HtmlString
    {
        /** @var Trip $trip */
        $trip = $this->getOwnerRecord();

        if ($trip->routing_source !== RoutingSource::GEOAPIFY
            && RoutingSettings::sourceFor((int) $trip->company_id) !== RoutingSource::GEOAPIFY) {
            return null;
        }

        return new HtmlString(
            'Powered by <a href="https://www.geoapify.com/" target="_blank" rel="noopener noreferrer" class="underline">Geoapify</a>'
            .' &middot; &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="underline">OpenStreetMap</a> contributors'
        );
    }

    /**
     * @param  Closure(RoutePlanner, Stop): mixed  $callback
     */
    protected function stopAction(string $name, string $icon, Closure $callback): Action
    {
        return Action::make($name)
            ->label(__(static::$lang.'.actions.'.$name.'.label'))
            ->icon($icon)
            ->iconButton()
            ->visible(fn (): bool => $this->mayEdit())
            ->action(fn (Stop $record) => $this->run(fn (RoutePlanner $planner) => $callback($planner, $record), $name));
    }

    /**
     * Refusals are ordinary here: a locked stop, a delivery before its
     * pickup, a map server that is down. The message names what to change.
     *
     * @param  Closure(RoutePlanner): mixed  $callback
     */
    protected function run(Closure $callback, string $name): void
    {
        try {
            $callback(app(RoutePlanner::class));
        } catch (RoutingRefused $e) {
            Notification::make()
                ->warning()
                ->title(__(static::$lang.'.refused'))
                ->body($e->getMessage())
                ->send();

            return;
        }

        $this->getOwnerRecord()->refresh();

        Notification::make()
            ->success()
            ->title(__(static::$lang.'.actions.'.$name.'.notification'))
            ->send();
    }

    protected function mayEdit(): bool
    {
        $trip = $this->getOwnerRecord();

        return in_array($trip->state, RoutePlanner::OPEN_STATES, true)
            && (Auth::user()?->can('update', $trip) ?? false);
    }
}
