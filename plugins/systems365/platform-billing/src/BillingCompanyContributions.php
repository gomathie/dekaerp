<?php

namespace Systems365\PlatformBilling;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Auth\Access\AuthorizationException;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\SubscriptionResource\Schemas\SubscriptionForm;
use Systems365\PlatformBilling\Filament\Support\ReportsServiceFailure;
use Systems365\PlatformBilling\Models\Price;
use Systems365\PlatformBilling\Services\CompanyAccountType;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;
use Throwable;

/**
 * Trial length, the commercial switch, and the seat limit, on the company
 * that is being edited. Module grants stay on Plugin Manager's section.
 * This does not write a company column: every change goes through a service.
 */
class BillingCompanyContributions
{
    /**
     * SeatCapacityService::setLimit does not check the actor. The screen
     * refuses everyone but a Super Admin so a forged Livewire call cannot
     * set another tenant's limit. That is this screen's access check, not a
     * second capacity rule.
     */
    public const ONLY_SUPER_ADMIN_SEATS = 'Only a Super Admin may set a seat limit.';

    public const PLAN_MODULES_UNTICKED = 'The chosen plan includes modules that are not ticked. Tick them, or choose another plan.';

    protected static bool $registered = false;

    protected static string $lang = 'platform-billing::filament/billing.company';

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        CompanySchemaRegistry::form('main.after', fn (): array => [static::planAtCreateSection(), static::section()]);
    }

    /**
     * CR-4: choose the plan while creating the company. Super Admin only,
     * because only they may start a subscription; a commercial company only,
     * because a test company switches later. Started by StartPlanAtOnboarding
     * inside the onboarding transaction. Not a company column.
     */
    protected static function planAtCreateSection(): Section
    {
        // One read per request: options, required and the helper text each
        // asked for the list, which ran the same price query three or four
        // times per render (Sentry DEKAERP-2M, N+1 on Create company).
        $prices = fn (): array => once(fn (): array => SubscriptionForm::priceOptions());

        return Section::make(__(static::$lang.'.plan-title'))
            ->description(__(static::$lang.'.plan-description'))
            ->icon('heroicon-o-banknotes')
            ->visible(fn (string $operation, Get $get): bool => $operation === 'create'
                && auth()->user() instanceof User && auth()->user()->isSuperAdmin()
                && $get('account_type') !== 'test')
            ->schema([
                Select::make('onboarding_price_id')
                    ->label(__(static::$lang.'.price'))
                    ->options($prices)
                    // Required whenever there is a plan to choose: a fresh
                    // installation with no prices must still create companies.
                    ->required(fn (): bool => $prices() !== [])
                    // An empty list alone looked broken in the CR-3 run (U25).
                    ->helperText(fn (): ?string => $prices() === [] ? __(static::$lang.'.no-plans') : null)
                    ->native(false)
                    ->dehydrated(false)
                    // U124 (CR-6 check, 2026-12-03): choosing a plan ticks its
                    // modules, so the form shows what the company will get.
                    ->live()
                    ->afterStateUpdated(function (Set $set, mixed $state): void {
                        if (filled($state)) {
                            $set('company_modules', static::planPluginIds((int) $state));
                        }
                    })
                    // Plugin Manager saves the ticked modules after the plan has
                    // started, replacing the company's set. An unticked plan module
                    // would be silently taken from a company paying for it, so the
                    // save is refused instead.
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if (blank($value)) {
                            return;
                        }

                        $ticked = array_map('intval', (array) ($get('company_modules') ?? []));

                        if (array_diff(static::planPluginIds((int) $value), $ticked) !== []) {
                            $fail(self::PLAN_MODULES_UNTICKED);
                        }
                    }),
            ]);
    }

    /**
     * The installed modules a plan includes, with what they depend on.
     *
     * @return array<int, int>
     */
    public static function planPluginIds(int $priceId): array
    {
        $names = Price::query()->with('plan')->find($priceId)?->plan?->included_plugins ?? [];

        if ($names === []) {
            return [];
        }

        $ids = Plugin::query()->whereIn('name', $names)->where('is_installed', true)->pluck('id')->all();

        return array_values(array_map('intval', app(PluginEntitlementService::class)->withDependenciesOf($ids)));
    }

    protected static function section(): Section
    {
        return Section::make(__(static::$lang.'.title'))
            ->description(__(static::$lang.'.description'))
            ->icon('heroicon-o-banknotes')
            ->visible(fn (?Company $record): bool => $record instanceof Company && $record->exists && static::maySee())
            ->schema([
                Text::make(fn (?Company $record): string => static::summary($record)),
                Actions::make([
                    Action::make('addTrialDays')
                        ->label(__(static::$lang.'.add-days'))
                        // Visible on a commercial company too. Hiding it would
                        // make CompanyAccountType's "only a test company"
                        // refusal unreachable from a forged action.
                        ->schema([
                            TextInput::make('test_days')
                                ->label(__(static::$lang.'.days'))
                                ->integer()
                                ->minValue(1)
                                ->required(),
                        ])
                        ->action(function (array $data, Company $record): void {
                            static::run(function (User $actor) use ($data, $record): void {
                                app(CompanyAccountType::class)->addDays(
                                    $actor,
                                    $record,
                                    (int) ($data['test_days'] ?? 0),
                                    new DateTimeImmutable('now', new DateTimeZone('UTC')),
                                );
                            });
                        }),
                    Action::make('switchToCommercial')
                        ->label(__(static::$lang.'.switch'))
                        ->requiresConfirmation()
                        // Same reason as add trial days: the service refuses a
                        // company that is already commercial.
                        ->schema([
                            Select::make('price_id')
                                ->label(__(static::$lang.'.price'))
                                ->options(fn (): array => SubscriptionForm::priceOptions())
                                ->required()
                                ->native(false),
                        ])
                        ->action(function (array $data, Company $record): void {
                            $price = Price::query()->find($data['price_id'] ?? 0);

                            if (! $price instanceof Price) {
                                return;
                            }

                            static::run(function (User $actor) use ($price, $record): void {
                                app(CompanyAccountType::class)->switchToCommercial(
                                    $actor,
                                    $record,
                                    $price,
                                    new DateTimeImmutable('now', new DateTimeZone('UTC')),
                                );
                            });
                        }),
                    Action::make('setSeatLimit')
                        ->label(__(static::$lang.'.set-seats'))
                        ->requiresConfirmation()
                        ->schema([
                            TextInput::make('seat_limit')
                                ->label(__(static::$lang.'.seat-limit'))
                                ->helperText(__(static::$lang.'.seat-help'))
                                ->integer()
                                ->minValue(0),
                        ])
                        ->action(function (array $data, Company $record): void {
                            static::run(function (User $actor) use ($data, $record): void {
                                // setLimit() does not check who is calling.
                                // Hiding the button is not the check: a forged
                                // action still reaches this line.
                                if (! $actor->isSuperAdmin()) {
                                    throw new AuthorizationException(self::ONLY_SUPER_ADMIN_SEATS);
                                }

                                $raw = $data['seat_limit'] ?? null;
                                $limit = ($raw === null || $raw === '') ? null : (int) $raw;
                                app(SeatCapacityService::class)->setLimit($record, $limit, $actor);
                            });
                        }),
                ])->key('platformBilling'),
            ]);
    }

    protected static function summary(?Company $record): string
    {
        if (! $record instanceof Company || ! $record->exists) {
            return '';
        }

        $fresh = $record->fresh() ?? $record;
        $seats = app(SeatCapacityService::class);
        $limit = $seats->limitFor($fresh);
        $used = $seats->usedSeats($fresh);
        $type = $fresh->account_type === 'test'
            ? __(static::$lang.'.test')
            : __(static::$lang.'.commercial');
        $ends = $fresh->test_ends_at?->timezone('UTC')->format('Y-m-d H:i') ?? '—';
        $limitText = $limit === null ? __(static::$lang.'.unlimited') : (string) $limit;

        return __(static::$lang.'.summary', [
            'type'  => $type,
            'ends'  => $ends,
            'used'  => $used,
            'limit' => $limitText,
        ]);
    }

    protected static function maySee(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && ($user->isSuperAdmin() || $user->isMultiCompanyAdmin());
    }

    protected static function run(callable $callback): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            abort(403);
        }

        try {
            $callback($actor);
            Notification::make()->success()->title(__(static::$lang.'.saved'))->send();
        } catch (Throwable $exception) {
            ReportsServiceFailure::notify($exception);
        }
    }
}
