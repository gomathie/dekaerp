<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Security\Models\User;
use Systems365\Support\Support\CompanyStorage;

/**
 * The vehicle page's Bookings tab (Fleet plan B5). Read only: bookings
 * change through the bookings list, where every action asks the service.
 *
 * Shown only to someone who may review bookings in the vehicle's company
 * (VehicleBookingService::mayReview, the rule behind the To review tab):
 * the tab lists other people's bookings, and anyone who can open the
 * vehicle is not enough.
 */
class BookingsRelationManager extends RelationManager
{
    protected static string $relationship = 'bookings';

    protected static string $lang = 'fleet::bookings';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && app(VehicleBookingService::class)->mayReview($user, (int) $ownerRecord->getAttribute('company_id'));
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(static::$lang.'.vehicle.tab');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('requester:id,name'))
            ->columns([
                TextColumn::make('starts_at')
                    ->label(__(static::$lang.'.table.starts-at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label(__(static::$lang.'.table.ends-at'))
                    ->dateTime(),
                TextColumn::make('requester.name')
                    ->label(__(static::$lang.'.table.requester')),
                TextColumn::make('purpose')
                    ->label(__(static::$lang.'.table.purpose'))
                    ->badge(),
                TextColumn::make('state')
                    ->label(__(static::$lang.'.table.state'))
                    ->badge(),
                TextColumn::make('distance')
                    ->label(__(static::$lang.'.table.distance'))
                    ->state(fn (VehicleBooking $record): ?string => $record->odometer_in !== null && $record->odometer_out !== null
                        ? number_format((float) $record->odometer_in - (float) $record->odometer_out, 1).' km'
                        : null)
                    ->placeholder('—'),
                IconColumn::make('damage_reported')
                    ->label(__(static::$lang.'.table.damage'))
                    ->boolean(),
            ])
            ->recordActions([
                // Links built from paths the service checked, escaped, and
                // served under the booking's own company prefix.
                Action::make('photos')
                    ->label(__(static::$lang.'.actions.photos'))
                    ->icon('heroicon-o-photo')
                    ->color('gray')
                    ->visible(fn (VehicleBooking $record): bool => filled($record->photos_out) || filled($record->photos_in))
                    ->modalHeading(__(static::$lang.'.actions.photos'))
                    ->modalSubmitAction(false)
                    ->modalContent(fn (VehicleBooking $record): HtmlString => new HtmlString(
                        static::photoLinks($record, $record->photos_out ?? [], __(static::$lang.'.actions.pick-up.label'))
                        .static::photoLinks($record, $record->photos_in ?? [], __(static::$lang.'.actions.return.label'))
                    )),
            ])
            ->defaultSort('starts_at', 'desc');
    }

    /**
     * @param  array<int, mixed>  $paths
     */
    protected static function photoLinks(VehicleBooking $booking, array $paths, string $heading): string
    {
        $links = collect($paths)
            ->filter(fn ($path): bool => VehicleBookingService::isPhotoPath($path))
            ->values()
            ->map(fn (string $path, int $index): string => '<li><a class="text-primary-600 underline" target="_blank" rel="noopener" href="'
                .e(CompanyStorage::url((int) $booking->company_id, $path)).'">'.e($heading.' '.($index + 1)).'</a></li>')
            ->implode('');

        return $links === '' ? '' : '<p class="font-medium">'.e($heading).'</p><ul class="mb-3 list-disc ps-5">'.$links.'</ul>';
    }
}
