<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\SubscriptionResource\Actions;

use DateTimeImmutable;
use DateTimeZone;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\SubscriptionResource\Schemas\SubscriptionForm;
use Systems365\PlatformBilling\Filament\Support\ReportsServiceFailure;
use Systems365\PlatformBilling\Models\Price;
use Systems365\PlatformBilling\Models\Subscription;
use Systems365\PlatformBilling\Services\SubscriptionLifecycle;
use Systems365\Security\Models\User;
use Throwable;

/**
 * The subscription lifecycle actions, used by the view page and by the View
 * panel on the subscriptions list, so both offer the same buttons. Every
 * action goes through SubscriptionLifecycle, which checks the actor; these
 * buttons are not the guard.
 */
class SubscriptionRecordActions
{
    protected static string $lang = 'platform-billing::filament/billing.subscriptions';

    /**
     * @return array<int, Action>
     */
    public static function make(?Subscription $record = null): array
    {
        $actions = [
            Action::make('activate')
                ->label(__(static::$lang.'.actions.activate'))
                ->requiresConfirmation()
                ->visible(fn (Subscription $record): bool => $record->status === 'draft')
                ->action(function (Subscription $record): void {
                    static::run(fn (User $actor) => app(SubscriptionLifecycle::class)->activate(
                        $record,
                        $actor,
                        new DateTimeImmutable('now', new DateTimeZone('UTC')),
                    ));
                }),
            Action::make('schedulePrice')
                ->label(__(static::$lang.'.actions.schedule'))
                ->requiresConfirmation()
                ->visible(fn (Subscription $record): bool => $record->status === 'active')
                ->schema([
                    Select::make('price_id')
                        ->label(__(static::$lang.'.form.price'))
                        ->options(fn (): array => SubscriptionForm::priceOptions())
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data, Subscription $record): void {
                    $price = Price::query()->find($data['price_id'] ?? 0);

                    if (! $price instanceof Price) {
                        return;
                    }

                    static::run(fn (User $actor) => app(SubscriptionLifecycle::class)->schedulePrice($record, $price, $actor));
                }),
            Action::make('cancelAtPeriodEnd')
                ->label(__(static::$lang.'.actions.cancel'))
                ->color('danger')
                ->requiresConfirmation()
                ->action(function (Subscription $record): void {
                    static::run(fn (User $actor) => app(SubscriptionLifecycle::class)->cancelAtPeriodEnd($record, $actor));
                }),
            Action::make('reactivate')
                ->label(__(static::$lang.'.actions.reactivate'))
                ->requiresConfirmation()
                ->visible(fn (Subscription $record): bool => ($record->status === 'active' && $record->cancel_at_period_end) || $record->status === 'expired')
                ->action(function (Subscription $record): void {
                    static::run(fn (User $actor) => app(SubscriptionLifecycle::class)->reactivate(
                        $record,
                        $actor,
                        new DateTimeImmutable('now', new DateTimeZone('UTC')),
                    ));
                }),
        ];

        if ($record instanceof Subscription) {
            foreach ($actions as $action) {
                $action->record($record);
            }
        }

        return $actions;
    }

    protected static function run(callable $callback): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            abort(403);
        }

        try {
            $callback($actor);
            Notification::make()->success()->title(__(static::$lang.'.actions.saved'))->send();
        } catch (Throwable $exception) {
            ReportsServiceFailure::notify($exception);
        }
    }
}
