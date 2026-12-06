{{-- "DEKA just got better" notice (user, 2026-12-05). A page left open across
     a deploy holds components built by the previous release, so Livewire
     refuses its next request with 419 (Sentry DEKAERP-25). bootstrap/app.php
     marks that one refusal with the X-Deka-Updated header; the script below
     replaces Livewire's bare "This page has expired" browser dialog with this
     notice. It is drawn in the page with no server call on purpose: a Filament
     notification is pushed through a Livewire request, which the old page
     would send with the same outdated token and which would fail the same way.
     Any other 419 (an expired session) keeps Livewire's own dialog. --}}
<template id="deka-app-update-template">
    <div role="alert" class="deka-app-update">
        <style>
            .deka-app-update {
                position: fixed; inset-inline: 1rem; bottom: calc(1rem + env(safe-area-inset-bottom, 0px));
                z-index: 60; margin-inline: auto; max-width: 26rem;
                display: flex; gap: .875rem; align-items: flex-start;
                padding: 1rem 1.125rem; border-radius: .75rem;
                background: var(--color-white, #fff); color: var(--gray-950, #030712);
                border: 1px solid var(--gray-200, #e5e7eb);
                box-shadow: 0 12px 32px -8px rgb(0 0 0 / .25);
                animation: deka-app-update-in .25s ease-out;
            }
            .dark .deka-app-update {
                background: var(--gray-900, #111827); color: var(--color-white, #fff);
                border-color: var(--gray-700, #374151);
            }
            .deka-app-update-icon {
                flex: none; display: inline-flex; padding: .5rem; border-radius: 9999px;
                background: var(--primary-50, #eff6ff); color: var(--primary-600, #2563eb);
            }
            .dark .deka-app-update-icon { background: var(--gray-800, #1f2937); color: var(--primary-400, #60a5fa); }
            .deka-app-update-title { font-weight: 600; font-size: .9375rem; line-height: 1.4; }
            .deka-app-update-body { margin-top: .25rem; font-size: .875rem; line-height: 1.5; color: var(--gray-600, #4b5563); }
            .dark .deka-app-update-body { color: var(--gray-300, #d1d5db); }
            @keyframes deka-app-update-in { from { opacity: 0; transform: translateY(.5rem); } }
            @media (prefers-reduced-motion: reduce) { .deka-app-update { animation: none; } }
        </style>

            <span aria-hidden="true" class="deka-app-update-icon">
                <x-filament::icon icon="heroicon-o-sparkles" style="width: 1.25rem; height: 1.25rem;" />
            </span>

            <div style="flex: 1; min-width: 0;">
                <p class="deka-app-update-title">
                    {{ __('support::app-update.title') }}
                </p>

                <p class="deka-app-update-body">
                    {{ __('support::app-update.body') }}
                </p>

                <div style="margin-top: .75rem;">
                    <x-filament::button type="button" size="sm" icon="heroicon-m-arrow-path" data-app-update-reload>
                        {{ __('support::app-update.action') }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    (() => {
        const show = () => {
            if (document.getElementById('deka-app-update')) {
                return;
            }

            const template = document.getElementById('deka-app-update-template');

            if (! template) {
                window.location.reload();

                return;
            }

            const notice = template.content.firstElementChild.cloneNode(true);
            notice.id = 'deka-app-update';
            notice.querySelector('[data-app-update-reload]')?.addEventListener('click', () => window.location.reload());
            document.body.appendChild(notice);
            notice.querySelector('[data-app-update-reload]')?.focus({ preventScroll: true });
        };

        const register = () => {
            if (window.dekaAppUpdateRegistered || ! window.Livewire?.interceptRequest) {
                return;
            }

            window.dekaAppUpdateRegistered = true;

            window.Livewire.interceptRequest(({ onError }) => {
                onError(({ response, preventDefault }) => {
                    if (response?.status !== 419 || response.headers?.get('X-Deka-Updated') !== '1') {
                        return;
                    }

                    preventDefault();
                    show();
                });
            });
        };

        register();
        document.addEventListener('livewire:init', register);
    })();
</script>
