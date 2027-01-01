<?php

namespace Systems365\Security\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Systems365\Security\Models\User;
use Systems365\Security\Models\UserDevice;
use Systems365\Security\Services\Push\FcmSender;
use Systems365\Security\Services\SeatCapacityService;
use Throwable;

/**
 * Delivers one alert to the phones of the named people in one company
 * (PushNotifications). One try only: a retry would buzz the phones that
 * already got it. Failures are reported with ids and the exception class,
 * never the address, the token or the text.
 */
class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    /**
     * @param  list<int>  $userIds
     * @param  array<string, string>  $parameters
     */
    public function __construct(
        public int $companyId,
        public array $userIds,
        public string $type,
        public string $recordId,
        public string $titleKey,
        public string $bodyKey,
        public array $parameters = [],
    ) {}

    public function handle(FcmSender $sender, SeatCapacityService $seats): void
    {
        if (! $sender->isConfigured()) {
            return;
        }

        // Asked again now: someone switched off or removed from the company
        // since the event must not be told about its records.
        $members = $seats->activeMembersQuery($this->companyId)
            ->whereIn('users.id', $this->userIds)
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($members === []) {
            return;
        }

        $languages = User::query()->whereIn('id', $members)->pluck('language', 'id');

        $devices = UserDevice::query()
            ->where('company_id', $this->companyId)
            ->whereIn('user_id', $members)
            ->get();

        foreach ($devices as $device) {
            $locale = $languages[$device->user_id] ?? null;
            $locale = is_string($locale) && $locale !== '' ? $locale : null;

            try {
                $result = $sender->send(
                    (string) $device->token,
                    mb_substr(strip_tags((string) __($this->titleKey, $this->parameters, $locale)), 0, 100),
                    mb_substr(strip_tags((string) __($this->bodyKey, $this->parameters, $locale)), 0, 240),
                    ['type' => $this->type, 'id' => $this->recordId],
                );

                if ($result === FcmSender::UNREGISTERED) {
                    $device->delete();
                }
            } catch (Throwable $exception) {
                report(new RuntimeException("Push [{$this->type}] to device {$device->id} for record {$this->recordId} failed (".class_basename($exception).').'));
            }
        }
    }
}
