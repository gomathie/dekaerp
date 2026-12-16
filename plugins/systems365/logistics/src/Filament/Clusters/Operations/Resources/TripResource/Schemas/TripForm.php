<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\CompanyMembers;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

class TripForm
{
    protected static string $lang = 'logistics::filament/clusters/operations/resources/trip';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__(static::$lang.'.form.sections.crew'))
                    ->columns(2)
                    ->schema([
                        Select::make('company_id')
                            ->label(__(static::$lang.'.form.fields.company'))
                            ->options(fn (): array => static::enabledCompanyOptions())
                            ->default(fn (): ?int => app(CompanyContext::class)->currentId())
                            ->required()
                            ->live()
                            // Locked after creation: the vehicle, driver and
                            // stops are all scoped to it, so changing it later
                            // would strand them in another company.
                            ->disabledOn('edit'),

                        TextInput::make('name')
                            ->label(__(static::$lang.'.form.fields.number'))
                            ->maxLength(255)
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder(__(static::$lang.'.form.fields.number-placeholder')),

                        // Only this company's active fleet. An archived vehicle
                        // or driver cannot be dispatched (DispatchService
                        // refuses), so offering them here would only produce a
                        // failure later.
                        Select::make('vehicle_id')
                            ->label(__(static::$lang.'.form.fields.vehicle'))
                            ->relationship(
                                'vehicle',
                                'registration_no',
                                fn (Builder $query, Get $get) => $query
                                    ->where('is_active', true)
                                    // WP-22: a trailer is hitched below, never driven.
                                    ->whereDoesntHave('vehicleType', fn (Builder $type) => $type->where('is_trailer', true))
                                    ->when($get('company_id'), fn (Builder $q, $company) => $q->where('company_id', $company)),
                            )
                            ->searchable()
                            ->preload(),

                        // WP-22 (G9): this company's active trailers only.
                        // DispatchService::assertTrailerFits() checks again.
                        Select::make('trailer_id')
                            ->label(__('logistics::trailers.fields.trailer'))
                            ->helperText(__('logistics::trailers.fields.trailer-help'))
                            ->relationship(
                                'trailer',
                                'registration_no',
                                fn (Builder $query, Get $get) => $query
                                    ->where('is_active', true)
                                    ->whereHas('vehicleType', fn (Builder $type) => $type->where('is_trailer', true))
                                    ->when($get('company_id'), fn (Builder $q, $company) => $q->where('company_id', $company)),
                            )
                            ->searchable()
                            ->preload(),

                        Select::make('driver_id')
                            ->label(__(static::$lang.'.form.fields.driver'))
                            ->relationship(
                                'driver',
                                'name',
                                fn (Builder $query, Get $get) => $query
                                    ->where('is_active', true)
                                    ->when($get('company_id'), fn (Builder $q, $company) => $q->where('company_id', $company)),
                            )
                            ->searchable()
                            ->preload(),

                        Select::make('dispatcher_id')
                            ->label(__(static::$lang.'.form.fields.dispatcher'))
                            ->options(fn (): array => CompanyMembers::options())
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make(__(static::$lang.'.form.sections.schedule'))
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('planned_start_at')
                            ->label(__(static::$lang.'.form.fields.planned-start-at'))
                            ->native(false),

                        DateTimePicker::make('planned_end_at')
                            ->label(__(static::$lang.'.form.fields.planned-end-at'))
                            ->native(false)
                            ->afterOrEqual('planned_start_at'),

                        // WP-17 (O7): where the vehicle loads.
                        TextInput::make('loading_dock')
                            ->label(__('logistics::trailers.fields.loading-dock'))
                            ->maxLength(255),

                        TextInput::make('odometer_start')
                            ->label(__(static::$lang.'.form.fields.odometer-start'))
                            ->numeric()
                            ->minValue(0),

                        TextInput::make('odometer_end')
                            ->label(__(static::$lang.'.form.fields.odometer-end'))
                            ->numeric()
                            ->minValue(0)
                            ->gte('odometer_start'),

                        Textarea::make('notes')
                            ->label(__(static::$lang.'.form.fields.notes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Only companies the user may act in AND that have Logistics switched on.
     *
     * @return array<int, string>
     */
    protected static function enabledCompanyOptions(): array
    {
        return Company::query()
            ->whereIn('id', LogisticsAccess::enabledCompanyIds())
            ->pluck('name', 'id')
            ->all();
    }
}
