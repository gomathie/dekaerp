<?php

namespace Systems365\Logistics\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Systems365\Logistics\Routing\GeoapifyRoutingProvider;
use Systems365\Logistics\Routing\RoutingSettings;
use Systems365\Support\Filament\Clusters\Settings\Support\IntegrationSchemaRegistry;
use Systems365\Support\Services\PlatformIntegrations;

/**
 * Geoapify on Settings › Integrations (owner, 2026-12-16): DEKA's own key,
 * used by every company that plans routes with Geoapify and has no key of
 * its own. Saved only after one test call passes with it (the GPS rule),
 * encrypted, and never shown again. Support never names Logistics; this
 * class adds the section.
 */
class IntegrationContributions
{
    /**
     * packageBooted() runs again from the installer and the test
     * bootstrapper, and the registry is static.
     */
    protected static bool $registered = false;

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        IntegrationSchemaRegistry::infolist('sections', fn (): array => [static::geoapify()], 10);
    }

    protected static function geoapify(): Section
    {
        $lang = 'logistics::routing.integration';

        return Section::make(__($lang.'.title'))
            ->description(__($lang.'.description'))
            ->icon('heroicon-o-map')
            ->schema([
                TextEntry::make('geoapify_status')
                    ->label(__($lang.'.status'))
                    ->badge()
                    ->state(fn (): string => match (RoutingSettings::platformGeoapifySource()) {
                        'saved'       => __($lang.'.status-saved'),
                        'environment' => __($lang.'.status-environment'),
                        default       => __($lang.'.status-none'),
                    })
                    ->color(fn (): string => RoutingSettings::platformGeoapifySource() === null ? 'gray' : 'success'),
                TextEntry::make('geoapify_tested_at')
                    ->label(__($lang.'.tested-at'))
                    ->state(fn (): string => PlatformIntegrations::find(RoutingSettings::GEOAPIFY_INTEGRATION)?->tested_at?->toDayDateTimeString() ?? '—'),
            ])
            ->columns(2)
            ->headerActions([
                Action::make('setGeoapifyKey')
                    ->label(__($lang.'.actions.set'))
                    ->icon('heroicon-o-key')
                    ->visible(fn (): bool => PlatformIntegrations::mayManage(Auth::user()))
                    ->schema([
                        TextInput::make('api_key')
                            ->label(__($lang.'.key'))
                            ->helperText(__($lang.'.key-help'))
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->required()
                            ->maxLength(128),
                    ])
                    ->action(function (array $data): void {
                        static::saveKey(trim((string) ($data['api_key'] ?? '')));

                        Notification::make()->success()->title(__('logistics::routing.integration.saved'))->send();
                    }),
                Action::make('removeGeoapifyKey')
                    ->label(__($lang.'.actions.remove'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(__($lang.'.actions.remove-description'))
                    ->visible(fn (): bool => PlatformIntegrations::mayManage(Auth::user())
                        && PlatformIntegrations::find(RoutingSettings::GEOAPIFY_INTEGRATION) !== null)
                    ->action(function (): void {
                        PlatformIntegrations::forget(RoutingSettings::GEOAPIFY_INTEGRATION, Auth::user());

                        Notification::make()->success()->title(__('logistics::routing.integration.removed'))->send();
                    }),
            ]);
    }

    /**
     * The one path that stores DEKA's Geoapify key: format, then a live test,
     * then the save. A failing key stores nothing. Public for the page and
     * its test; PlatformIntegrations::save() repeats the Super Admin check.
     */
    public static function saveKey(string $key): void
    {
        if (! PlatformIntegrations::mayManage(Auth::user())) {
            throw ValidationException::withMessages([
                'api_key' => __('support::filament/clusters/integrations.errors.not-allowed'),
            ]);
        }

        if (! preg_match('/^[A-Za-z0-9_-]{8,128}$/', $key)) {
            throw ValidationException::withMessages([
                'api_key' => __('logistics::routing.refusals.geoapify-key-format'),
            ]);
        }

        try {
            (new GeoapifyRoutingProvider($key))->testConnection();
        } catch (RoutingRefused $e) {
            throw ValidationException::withMessages([
                'api_key' => __('logistics::routing.refusals.geoapify-test-failed', ['reason' => $e->getMessage()]),
            ]);
        }

        PlatformIntegrations::save(RoutingSettings::GEOAPIFY_INTEGRATION, ['api_key' => $key], [], Auth::user());
    }
}
