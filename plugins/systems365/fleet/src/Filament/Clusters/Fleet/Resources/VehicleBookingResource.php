<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Filament\Clusters\Fleet;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages\BookingCalendar;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages\CreateVehicleBooking;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages\ListVehicleBookings;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Schemas\VehicleBookingForm;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Tables\VehicleBookingsTable;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Security\Models\User;
use Systems365\Security\Services\TenantRoleResolver;

/**
 * Vehicle bookings (Fleet plan B2, screens B3): Book a vehicle, My bookings
 * and Bookings to review. Shield generates its permissions, approve and
 * manage included. Every change goes through VehicleBookingService.
 */
class VehicleBookingResource extends Resource
{
    protected static ?string $model = VehicleBooking::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = Fleet::class;

    public static function getModelLabel(): string
    {
        return __('fleet::models/vehicle-booking.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('fleet::bookings.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return VehicleBookingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VehicleBookingsTable::configure($table);
    }

    /**
     * Own bookings, plus every booking of a company where this person may
     * approve or manage bookings. Never wider: CompanyScope still applies.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()->with(['vehicle:id,registration_no,name', 'requester:id,name']);

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        $service = app(VehicleBookingService::class);
        // Membership through the one reader (TenantRoleResolver), never the
        // table directly.
        $companyIds = collect(app(TenantRoleResolver::class)->membershipIds($user))
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $service->mayReview($user, $id) && FleetAccess::enabledFor($id))
            ->values()
            ->all();

        return $query->where(fn (Builder $query) => $query
            ->where('requester_id', $user->getKey())
            ->orWhereIn('company_id', $companyIds ?: [0]));
    }

    public static function getPages(): array
    {
        return [
            'index'    => ListVehicleBookings::route('/'),
            'create'   => CreateVehicleBooking::route('/create'),
            'calendar' => BookingCalendar::route('/calendar'),
        ];
    }
}
