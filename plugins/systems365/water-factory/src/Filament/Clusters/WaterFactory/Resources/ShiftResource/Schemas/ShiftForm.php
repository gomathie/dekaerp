<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Inventory\Models\Product;
use Systems365\Manufacturing\Models\WorkCenter;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;

class ShiftForm
{
    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/shift';

    public static function configure(Schema $schema): Schema
    {
        $companyId = app(CompanyContext::class)->currentId();
        $setting = $companyId ? CompanySetting::forCompany($companyId) : null;
        $shifts = collect($setting?->shiftNames() ?? CompanySetting::DEFAULT_SHIFTS)
            ->mapWithKeys(fn (string $name): array => [$name => $name])
            ->all();

        return $schema->components([
            DatePicker::make('produced_on')
                ->label(__(static::$lang.'.form.fields.produced-on'))
                ->default(now())
                ->required()
                ->native(false),
            Select::make('shift_name')
                ->label(__(static::$lang.'.form.fields.shift-name'))
                ->options($shifts)
                ->required(),
            Select::make('work_center_id')
                ->label(__(static::$lang.'.form.fields.work-center'))
                ->options(fn (): array => WorkCenter::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable(),
            Select::make('product_id')
                ->label(__(static::$lang.'.form.fields.product'))
                ->options(fn (): array => Product::query()->where('is_storable', true)->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->required(),
            TextInput::make('good_bags')
                ->label(__(static::$lang.'.form.fields.good-bags'))
                ->numeric()
                ->minValue(1)
                ->required(),
            TextInput::make('rejected_sachets')
                ->label(__(static::$lang.'.form.fields.rejected-sachets'))
                ->numeric()
                ->minValue(0)
                ->default(0),
            TextInput::make('film_used_kg')
                ->label(__(static::$lang.'.form.fields.film-used'))
                ->numeric()
                ->minValue(0)
                ->default(0),
            Select::make('film_lot_id')
                ->label(__(static::$lang.'.form.fields.film-lot'))
                ->relationship(
                    name: 'filmLot',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn (Builder $query) => $query->orderBy('name'),
                )
                ->searchable(),
            TextInput::make('packing_used')
                ->label(__(static::$lang.'.form.fields.packing-used'))
                ->numeric()
                ->minValue(0)
                ->default(0),
            TextInput::make('labels_used')
                ->label(__(static::$lang.'.form.fields.labels-used'))
                ->numeric()
                ->minValue(0)
                ->default(0),
            TextInput::make('downtime_minutes')
                ->label(__(static::$lang.'.form.fields.downtime-minutes'))
                ->numeric()
                ->minValue(0)
                ->default(0),
            TextInput::make('downtime_reason')
                ->label(__(static::$lang.'.form.fields.downtime-reason'))
                ->maxLength(255),
            Textarea::make('notes')
                ->label(__(static::$lang.'.form.fields.notes'))
                ->rows(3),
        ]);
    }
}
