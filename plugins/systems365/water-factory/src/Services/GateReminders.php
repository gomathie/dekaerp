<?php

namespace Systems365\WaterFactory\Services;

use Filament\Notifications\Notification;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\WaterFactory\Models\GateLoad;

/**
 * Tell the office about a load waiting for its invoice (plan 13 §6.4 Route B,
 * step 3). Only active members of the load's company who may sell at the
 * gate are told; the role alone is true for every company, so membership
 * comes first. A failure to notify never undoes the load.
 */
class GateReminders
{
    public function loadWaiting(GateLoad $load): void
    {
        try {
            // The members query is a plain join (users + memberships): read the users through it by id.
            $users = User::query()
                ->whereIn('id', app(SeatCapacityService::class)->activeMembersQuery((int) $load->company_id)->select('users.id'))
                ->get()
                ->filter(fn (User $user): bool => $this->holds($user, GateSales::PERMISSION_SELL, (int) $load->company_id));

            if ($users->isEmpty()) {
                return;
            }

            $lang = 'water-factory::filament/clusters/water-factory/resources/gate-load';

            // Driver and plate are people's own text: escaped, since Filament prints the body as HTML.
            Notification::make()
                ->title(__($lang.'.reminder.title'))
                ->body(e(__($lang.'.reminder.body', [
                    'quantity' => $load->quantity,
                    'driver'   => $load->driver_name ?? '—',
                    'vehicle'  => $load->vehicle_registration ?? '—',
                ])))
                ->sendToDatabase($users);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    protected function holds(User $user, string $permission, int $companyId): bool
    {
        try {
            return $user->hasPermissionInCompany($permission, $companyId);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }
}
