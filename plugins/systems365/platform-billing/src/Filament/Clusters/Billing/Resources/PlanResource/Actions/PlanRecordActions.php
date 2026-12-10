<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Schemas\PlanForm;
use Systems365\PlatformBilling\Filament\Support\ReportsServiceFailure;
use Systems365\PlatformBilling\Models\Plan;
use Systems365\PlatformBilling\Models\Price;
use Systems365\PlatformBilling\Services\PlanCatalog;
use Systems365\PlatformBilling\Support\Money;
use Systems365\Security\Models\User;
use Throwable;

/**
 * The plan's price and status actions, used by the view page and by the
 * View panel on the plans list, so both offer the same buttons. Every action
 * goes through PlanCatalog, which checks the actor; these buttons are not the
 * guard.
 */
class PlanRecordActions
{
    protected static string $lang = 'platform-billing::filament/billing.plans';

    /**
     * @return array<int, Action>
     */
    public static function make(?Plan $record = null): array
    {
        $actions = [
            Action::make('addPrice')
                ->label(__(static::$lang.'.actions.add-price'))
                ->visible(fn (Plan $record): bool => (bool) $record->is_active)
                ->schema([
                    TextInput::make('amount')
                        ->label(__(static::$lang.'.form.amount'))
                        ->required(),
                    Select::make('interval_months')
                        ->label(__(static::$lang.'.form.interval'))
                        ->options(PlanForm::intervals())
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data, Plan $record): void {
                    static::run(function (User $actor) use ($data, $record): void {
                        app(PlanCatalog::class)->addPrice($actor, $record, $data['amount'] ?? null, $data['interval_months'] ?? null);
                    });
                }),
            Action::make('deactivatePrice')
                ->label(__(static::$lang.'.actions.deactivate-price'))
                ->requiresConfirmation()
                ->schema([
                    Select::make('price_id')
                        ->label(__(static::$lang.'.form.amount'))
                        ->options(fn (Plan $record): array => $record->prices()
                            ->where('is_active', true)
                            ->orderBy('interval_months')
                            ->get()
                            ->mapWithKeys(function (Price $price): array {
                                $amount = Money::of((int) $price->amount_minor, (string) $price->currency)->toDecimal();
                                $interval = PlanForm::intervals()[(int) $price->interval_months] ?? (string) $price->interval_months;

                                return [$price->getKey() => $interval.' — '.$amount.' '.$price->currency];
                            })
                            ->all())
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data, Plan $record): void {
                    $price = $record->prices()->whereKey($data['price_id'] ?? 0)->first();

                    if (! $price instanceof Price) {
                        return;
                    }

                    static::run(function (User $actor) use ($price): void {
                        app(PlanCatalog::class)->deactivatePrice($actor, $price);
                    });
                }),
            Action::make('deactivatePlan')
                ->label(__(static::$lang.'.actions.deactivate-plan'))
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (Plan $record): bool => (bool) $record->is_active)
                ->action(function (Plan $record): void {
                    static::run(function (User $actor) use ($record): void {
                        app(PlanCatalog::class)->deactivatePlan($actor, $record);
                    });
                }),
            Action::make('activatePlan')
                ->label(__(static::$lang.'.actions.activate-plan'))
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Plan $record): bool => ! $record->is_active)
                ->action(function (Plan $record): void {
                    static::run(function (User $actor) use ($record): void {
                        app(PlanCatalog::class)->activatePlan($actor, $record);
                    });
                }),
        ];

        if ($record instanceof Plan) {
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
