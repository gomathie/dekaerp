<?php

namespace Systems365\Account\Services;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Jobs\SendInvoiceReminder;
use Systems365\Account\Models\CompanySetting;
use Systems365\Account\Models\InvoiceReminder;
use Systems365\Account\Models\Move;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Throwable;

class InvoiceReminders
{
    public const LANG = 'accounts::filament/resources/invoice/actions/send-reminder';

    public const MAX_BULK = 200;

    public static function maySend(?object $user, int $companyId): bool
    {
        // Services must repeat the tenant and ability checks skipped by Gate::before.
        if (! $user instanceof User || ! $user->is_active || $user->trashed()
            || ! app(CompanyContext::class)->mayWriteTo($companyId)
            || ! PluginEntitlement::enabledForCompany('accounts', $companyId)) {
            return false;
        }
        if ($user->isSuperAdmin()) {
            return true;
        }
        foreach (['update_account_invoice', 'update_invoice_invoice'] as $permission) {
            try {
                if ($user->hasPermissionInCompany($permission, $companyId)) {
                    return true;
                }
            } catch (PermissionDoesNotExist) {
                // An unregistered optional-module permission means denied, not a broken mail job.
                continue;
            }
        }

        return false;
    }

    public static function mayConfigure(?object $user, int $companyId): bool
    {
        return static::maySend($user, $companyId)
            && ($user->isSuperAdmin() || $user->isMultiCompanyAdmin() || $user->isCompanyAdmin($companyId));
    }

    public function configure(int $companyId, bool $enabled, int $days): void
    {
        // A forged Livewire call may not configure another company's mail.
        if (! static::mayConfigure(auth()->user(), $companyId)) {
            throw ValidationException::withMessages(['company' => __(self::LANG.'.permission')]);
        }
        if ($days < 1 || $days > 365) {
            throw ValidationException::withMessages(['days' => __(self::LANG.'.days-invalid')]);
        }

        $setting = CompanySetting::forCompany($companyId);
        $setting->forceFill([
            'invoice_reminders_enabled'    => $enabled,
            'invoice_reminder_days'        => $days,
            'invoice_reminder_user_id'     => auth()->id(),
            'invoice_reminders_started_at' => $enabled
                ? ($setting->invoice_reminders_enabled ? $setting->invoice_reminders_started_at : now())
                : null,
        ])->save();
    }

    /** @return array{queued: int, skipped: int} */
    public function queueBatch(Collection $records): array
    {
        // A select-all request must not create an unbounded synchronous workload.
        if ($records->count() > self::MAX_BULK) {
            throw ValidationException::withMessages(['records' => __(self::LANG.'.limit')]);
        }

        $counts = ['queued' => 0, 'skipped' => 0];
        foreach ($records as $record) {
            try {
                $move = Move::withoutGlobalScopes()->where('company_id', $record->company_id)->find($record->getKey());
                if (! $move) {
                    $counts['skipped']++;

                    continue;
                }
                app(MoveWorkflow::class)->assertReminder($move);
                $delivery = $this->enqueue($move, 'manual', today()->toDateString());
                $counts[$delivery->status === 'pending' ? 'queued' : 'skipped']++;
            } catch (ValidationException) {
                // Paid, deleted, inaccessible or undeliverable rows must not stop eligible rows.
                $counts['skipped']++;
            }
        }

        return $counts;
    }

    public function queueDue(): void
    {
        foreach (CompanySetting::withoutGlobalScopes()->where('invoice_reminders_enabled', true)->lazyById(100) as $setting) {
            $this->asSender((int) $setting->company_id, $setting->invoice_reminder_user_id, function () use ($setting): void {
                // Activation must not chase the company's entire historical backlog.
                if (! $setting->invoice_reminders_started_at) {
                    return;
                }

                $days = (int) $setting->invoice_reminder_days;
                $moves = Move::withoutGlobalScopes()->where('company_id', $setting->company_id)
                    ->where('move_type', MoveType::OUT_INVOICE)->where('state', MoveState::POSTED)
                    ->whereIn('payment_state', [PaymentState::NOT_PAID, PaymentState::PARTIAL])
                    ->whereDate('invoice_date_due', '<=', today()->subDays($days))
                    ->whereDate('invoice_date_due', '>=', $setting->invoice_reminders_started_at->subDays($days)->toDateString())
                    // IZ-5: someone chose "Stop reminders" on this invoice.
                    // A manual Send reminder still works.
                    ->whereNotExists(fn ($query) => $query->selectRaw('1')
                        ->from('accounts_invoice_follow_ups')
                        ->whereColumn('accounts_invoice_follow_ups.move_id', 'accounts_account_moves.id')
                        ->where('accounts_invoice_follow_ups.reminders_stopped', true))
                    ->lazyById(100);

                foreach ($moves as $move) {
                    try {
                        app(MoveWorkflow::class)->assertReminder($move);
                        $this->enqueue($move, 'automatic', $move->invoice_date_due->copy()->addDays($days)->toDateString());
                    } catch (ValidationException) {
                        // One missing address or read-only company must not block the rest.
                        continue;
                    }
                }
            });
        }
    }

    private function enqueue(Move $move, string $kind, string $scheduledOn): InvoiceReminder
    {
        $dueDate = $move->invoice_date_due->toDateString();
        $key = $kind.':'.$move->id.':'.($kind === 'automatic' ? $dueDate : $scheduledOn);
        $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $move->company_id, 'deduplication_key' => $key],
            ['move_id' => $move->id, 'user_id' => auth()->id(), 'kind' => $kind, 'due_date' => $dueDate, 'scheduled_on' => $scheduledOn, 'status' => 'pending'],
        );

        if ($delivery->status === 'pending') {
            $delivery->forceFill(['user_id' => auth()->id(), 'scheduled_on' => $scheduledOn])->save();
            SendInvoiceReminder::dispatch((int) $delivery->id)->afterCommit();
        }

        return $delivery;
    }

    public function deliver(int $reminderId): void
    {
        $delivery = InvoiceReminder::withoutGlobalScopes()->find($reminderId);
        if (! $delivery) {
            return;
        }

        // Only one worker may attempt this delivery; completed replays do nothing.
        $claimed = InvoiceReminder::withoutGlobalScopes()->whereKey($reminderId)
            ->whereIn('status', ['pending', 'failed'])->update(['status' => 'sending', 'attempted_at' => now(), 'failure_reason' => null]);
        if (! $claimed) {
            return;
        }

        try {
            $sent = $this->asSender((int) $delivery->company_id, $delivery->user_id, function () use ($delivery): bool {
                // A parent read must retain the recorded company, even without web scopes.
                $move = Move::withoutGlobalScopes()->where('company_id', $delivery->company_id)->find($delivery->move_id);
                if (! $move || $move->invoice_date_due?->toDateString() !== $delivery->due_date->toDateString()) {
                    return false;
                }
                if ($delivery->kind === 'automatic') {
                    $setting = CompanySetting::forCompany((int) $delivery->company_id);
                    $scheduled = $move->invoice_date_due->copy()->addDays($setting->invoice_reminder_days)->startOfDay();
                    // Settings, responsible user and eligibility can change while queued.
                    if (! $setting->invoice_reminders_enabled || ! $setting->invoice_reminders_started_at
                        || (int) $setting->invoice_reminder_user_id !== (int) $delivery->user_id
                        || $scheduled->gt(today()) || $scheduled->lt($setting->invoice_reminders_started_at->startOfDay())) {
                        return false;
                    }
                    // IZ-5: "Stop reminders" chosen after this one was queued.
                    if (InvoiceFollowUps::remindersStopped($move)) {
                        return false;
                    }
                }
                app(MoveWorkflow::class)->deliverReminder($move);

                return true;
            });
            InvoiceReminder::withoutGlobalScopes()->whereKey($reminderId)->update([
                'status' => $sent ? 'sent' : 'skipped', 'sent_at' => $sent ? now() : null,
            ]);
        } catch (ValidationException) {
            InvoiceReminder::withoutGlobalScopes()->whereKey($reminderId)->update(['status' => 'skipped']);
        } catch (Throwable) {
            // Transport errors may contain credentials or customer content; keep only a safe code.
            InvoiceReminder::withoutGlobalScopes()->whereKey($reminderId)->update(['status' => 'failed', 'failure_reason' => 'delivery-failed']);
            throw new RuntimeException(__(self::LANG.'.failed'));
        }
    }

    private function asSender(int $companyId, ?int $userId, Closure $callback): mixed
    {
        $user = $userId ? User::withoutGlobalScopes()->whereNull('deleted_at')->find($userId) : null;
        $company = Company::withoutGlobalScopes()->whereNull('deleted_at')->find($companyId);
        // Removed senders and inactive companies must not keep sending scheduled mail.
        if (! $user?->is_active || ! $company?->is_active) {
            return null;
        }

        $previousDriver = Auth::getDefaultDriver();
        $previousContext = app(CompanyContext::class);
        $guard = Auth::guard('web');
        $previous = $guard->hasUser() ? $guard->user() : null;
        Auth::shouldUse('web');
        $guard->setUser($user);
        app()->forgetInstance(CompanyContext::class);
        try {
            return app(CompanyContext::class)->runFor($companyId, fn () => static::maySend($user, $companyId) ? $callback() : null);
        } finally {
            $previous ? $guard->setUser($previous) : $guard->forgetUser();
            Auth::shouldUse($previousDriver);
            // Synchronous queue drivers may run inside an API request with a forced company.
            app()->instance(CompanyContext::class, $previousContext);
        }
    }
}
