<?php

namespace Systems365\Purchase\Filament\Customer\Clusters\Account\Resources;

use Filament\Http\Middleware\Authenticate;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Systems365\Purchase\Filament\Customer\Clusters\Account\Resources\OrderResource\Schemas\OrderInfolist;
use Systems365\Purchase\Filament\Customer\Clusters\Account\Resources\OrderResource\Tables\OrdersTable;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Support\PurchasesAccess;
use Systems365\Website\Filament\Customer\Clusters\Account;

class OrderResource extends Resource
{
    public static function canAccess(): bool
    {
        return PurchasesAccess::enabledForCustomer(Auth::guard('customer')->user());
    }

    protected static ?string $model = Order::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $cluster = Account::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|array $routeMiddleware = [Authenticate::class];

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }
}
