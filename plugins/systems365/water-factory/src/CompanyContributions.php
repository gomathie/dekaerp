<?php

namespace Systems365\WaterFactory;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Services\FactoryStart;

/**
 * "Start water factory" on the company page's Modules tab, for a Super
 * Admin (grants are Super Admin only, D-SAAS-06). Contributed through
 * CompanySchemaRegistry because `support` must not name this plugin.
 */
class CompanyContributions
{
    /**
     * Registry contributions accumulate and packageBooted() can run more than
     * once, which would render the callout twice.
     */
    protected static bool $registered = false;

    protected static string $lang = 'water-factory::filament/contributions/company';

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        CompanySchemaRegistry::infolist('page.modules', fn (): array => [static::startCallout()], 30);
    }

    protected static function startCallout(): Callout
    {
        return Callout::make('start_water_factory')
            ->heading(__(static::$lang.'.title'))
            ->description(__(static::$lang.'.description'))
            ->icon('heroicon-o-beaker')
            ->color('info')
            ->visible(fn (?Company $record): bool => $record instanceof Company
                && $record->exists
                && static::mayStart()
                && ! CompanySetting::forCompany((int) $record->getKey())->is_enabled)
            ->footerActions([
                Action::make('startWaterFactory')
                    ->label(__(static::$lang.'.action'))
                    ->requiresConfirmation()
                    ->action(function (?Company $record): void {
                        // Repeated here and in the service: a Livewire call can be forged.
                        if (! $record instanceof Company || ! static::mayStart()) {
                            Notification::make()->danger()->title(__(static::$lang.'.refused'))->send();

                            return;
                        }

                        try {
                            app(FactoryStart::class)->start($record);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                            return;
                        } catch (AuthorizationException) {
                            Notification::make()->danger()->title(__(static::$lang.'.refused'))->send();

                            return;
                        }

                        Notification::make()->success()->title(__(static::$lang.'.done'))->send();
                    }),
            ]);
    }

    protected static function mayStart(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && $user->isSuperAdmin();
    }
}
