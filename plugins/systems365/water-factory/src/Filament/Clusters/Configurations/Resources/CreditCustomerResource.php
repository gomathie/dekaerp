<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Resources;

use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\Configurations;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\CreditCustomerResource\Pages\ManageCreditCustomers;
use Systems365\WaterFactory\Models\CreditCustomer;

/** Customers who may load at the gate before paying (plan 13 D-GF-11). */
class CreditCustomerResource extends Resource
{
    protected static ?string $model = CreditCustomer::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?int $navigationSort = 30;

    protected static ?string $cluster = Configurations::class;

    protected static ?string $slug = 'credit-customers';

    protected static string $lang = 'water-factory::filament/clusters/configurations/resources/credit-customer';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('partner_id')
                ->label(__(static::$lang.'.customer'))
                ->options(fn (): array => Partner::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all())
                ->searchable()
                ->required()
                ->unique(table: 'water_factory_credit_customers', column: 'partner_id', modifyRuleUsing: fn ($rule) => $rule->where('company_id', app(CompanyContext::class)->currentId())),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('partner.name')->label(__(static::$lang.'.customer'))->searchable(),
                TextColumn::make('created_at')->label(__(static::$lang.'.since'))->date(),
            ])
            ->recordActions([
                DeleteAction::make()->label(__(static::$lang.'.remove')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCreditCustomers::route('/'),
        ];
    }
}
