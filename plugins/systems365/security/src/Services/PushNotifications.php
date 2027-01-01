<?php

namespace Systems365\Security\Services;

use Closure;
use InvalidArgumentException;
use RuntimeException;
use Systems365\Security\Jobs\SendPushNotification;
use Systems365\Security\Models\User;
use Systems365\Security\Models\UserDevice;
use Systems365\Security\Services\Push\FcmSender;
use Systems365\Support\Services\AppCapabilities;
use Systems365\Support\Services\ApprovalInbox;
use Throwable;

/**
 * Phone alerts for the mobile app (2026-12-31). Each module calls this from
 * its own event and names who should be told; security never names a module.
 *
 * - `data` is exactly `{type, id}`: the app opens that screen and loads the
 *   record through the API, which asks the person's rights again.
 * - Title and body are translation keys, rendered in each recipient's own
 *   language by the job. Callers pass only what that recipient may already
 *   see on that screen: never a customer amount.
 * - Sent after the commit, queued. A failure here never stops the business
 *   action that raised it: it is reported (class name only) and dropped.
 * - The job asks again, when it runs, that each person is still an active
 *   member of the record's company; a device row proves membership only on
 *   the day it was written.
 */
class PushNotifications
{
    public const TYPES = ['approval', 'trip', 'payment', 'booking'];

    public function __construct(private FcmSender $sender) {}

    public function enabled(): bool
    {
        return $this->sender->isConfigured();
    }

    /**
     * @param  iterable<int, User|int>  $users
     * @param  array<string, scalar|null>  $parameters
     */
    public function send(int $companyId, iterable $users, string $type, int|string $id, string $titleKey, string $bodyKey, array $parameters = []): void
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException("Unknown push type [{$type}].");
        }

        try {
            if (! $this->enabled() || $companyId <= 0) {
                return;
            }

            $userIds = collect($users)
                ->map(fn (User|int $user): int => $user instanceof User ? (int) $user->getKey() : $user)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();

            if ($userIds === []) {
                return;
            }

            SendPushNotification::dispatch($companyId, $userIds, $type, (string) $id, $titleKey, $bodyKey, array_map(
                fn ($value): string => (string) $value,
                $parameters,
            ))->afterCommit();
        } catch (Throwable $exception) {
            report(new RuntimeException("Push [{$type}] for record {$id} in company {$companyId} was not queued (".class_basename($exception).').'));
        }
    }

    /**
     * Everyone who may decide this approval type in the company: the same
     * rule the app's approval inbox asks (ApprovalInbox::allows()).
     *
     * @param  array<string, scalar|null>  $parameters
     */
    public function toApprovers(int $companyId, string $approvalType, int $id, string $titleKey, string $bodyKey, array $parameters = [], ?int $exceptUserId = null): void
    {
        $this->toMembersWhere($companyId, 'approval', $id, $titleKey, $bodyKey, $parameters,
            fn (User $user): bool => (int) $user->getKey() !== $exceptUserId && ApprovalInbox::allows($user, $companyId, $approvalType));
    }

    /**
     * Everyone for whom the app shows that `/me` flag in the company: the
     * flag is the screen's own rule, registered by its module.
     *
     * @param  array<string, scalar|null>  $parameters
     */
    public function toFlag(int $companyId, string $flag, string $type, int $id, string $titleKey, string $bodyKey, array $parameters = []): void
    {
        $this->toMembersWhere($companyId, $type, $id, $titleKey, $bodyKey, $parameters,
            fn (User $user): bool => AppCapabilities::allows($user, $companyId, $flag));
    }

    /**
     * Only people with a phone registered for this company are asked, so a
     * large company does not pay a permission check per member.
     *
     * @param  array<string, scalar|null>  $parameters
     * @param  Closure(User): bool  $rule
     */
    protected function toMembersWhere(int $companyId, string $type, int $id, string $titleKey, string $bodyKey, array $parameters, Closure $rule): void
    {
        try {
            if (! $this->enabled()) {
                return;
            }

            $users = User::query()
                ->whereIn('id', app(SeatCapacityService::class)->activeMembersQuery($companyId)->select('users.id'))
                ->whereIn('id', UserDevice::query()->where('company_id', $companyId)->select('user_id'))
                ->get()
                ->filter($rule);
        } catch (Throwable $exception) {
            report(new RuntimeException("Push [{$type}] recipients for record {$id} in company {$companyId} failed (".class_basename($exception).').'));

            return;
        }

        $this->send($companyId, $users, $type, $id, $titleKey, $bodyKey, $parameters);
    }
}
