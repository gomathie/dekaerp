<?php

namespace Systems365\Support;

use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Systems365\Support\Filament\Contributions\DashboardBannerContributions;

class SupportPlugin implements Plugin
{
    public function getId(): string
    {
        return 'support';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public function register(Panel $panel): void
    {
        $panel
            ->when($panel->getId() == 'admin', function (Panel $panel) {
                $panel->passwordReset()
                    ->discoverResources(
                        in: __DIR__.'/Filament/Resources',
                        for: 'Systems365\\Support\\Filament\\Resources'
                    )
                    ->discoverPages(
                        in: __DIR__.'/Filament/Pages',
                        for: 'Systems365\\Support\\Filament\\Pages'
                    )
                    ->discoverClusters(
                        in: __DIR__.'/Filament/Clusters',
                        for: 'Systems365\\Support\\Filament\\Clusters'
                    )
                    ->discoverClusters(
                        in: __DIR__.'/Filament/Widgets',
                        for: 'Systems365\\Support\\Filament\\Widgets'
                    )
                    ->renderHook(
                        'panels::body.end',
                        fn (): string => Filament::auth()->check()
                            ? Blade::render("@livewire('quick-navigation')")
                            : '',
                    )
                    // Replaces Livewire's bare "This page has expired" dialog
                    // after a deploy with a friendly reload notice (DEKAERP-25).
                    ->renderHook(
                        'panels::body.end',
                        fn (): string => view('support::app-update')->render(),
                    );
            });
    }

    public function boot(Panel $panel): void
    {
        DashboardBannerContributions::register($panel);

        FilamentView::registerRenderHook(
            name: 'panels::scripts.before',
            hook: fn () => new HtmlString(html: "
            <script>
                document.addEventListener('livewire:navigated', function() {
                    setTimeout(() => {
                        const activeSidebarItem = document.querySelector('nav .fi-sidebar-item-active');

                        const sidebarWrapper = document.querySelector('nav.fi-sidebar-nav');
    
                        if (sidebarWrapper && activeSidebarItem) {
                            sidebarWrapper.scrollTo(0, activeSidebarItem.offsetTop - 250);
                        }
                    }, 0);
                });

                /* View Transitions API – Progressive Enhancement */
                if (typeof Livewire !== 'undefined') {
                    Livewire.hook('request', ({ respond, succeed, fail }) => {
                        respond(({ status, response }) => {
                            if (status !== 200 || !document.startViewTransition) return;

                            document.startViewTransition(() => {
                                return new Promise((resolve) => {
                                    succeed(({ snapshot, effects }) => {
                                        queueMicrotask(resolve);
                                    });

                                    fail(() => {
                                        queueMicrotask(resolve);
                                    });
                                });
                            });
                        });
                    });
                }
            </script>
        "));
    }
}
