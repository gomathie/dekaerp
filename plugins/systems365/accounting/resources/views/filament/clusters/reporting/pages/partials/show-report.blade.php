{{-- Reports run on demand (user, 2026-12-01; Support ShowsReportOnDemand): the figures below are computed only after Generate report (named Show report until 2026-12-02), and again after a filter changes. --}}
<div class="flex flex-wrap items-center gap-3">
    <x-filament::button
        wire:click="showReport"
        wire:target="showReport"
        icon="heroicon-o-play"
    >
        {{ __('support::report-pdf.on-demand.show') }}
    </x-filament::button>
</div>

@unless ($this->reportShown)
    <x-filament::section>
        <div class="flex flex-col items-center gap-2 py-6 text-center">
            <x-filament::icon icon="heroicon-o-play" class="h-8 w-8 text-gray-400 dark:text-gray-500" />
            <p class="text-base font-semibold text-gray-950 dark:text-white">{{ __('support::report-pdf.on-demand.heading') }}</p>
            <p class="max-w-prose text-sm text-gray-500 dark:text-gray-400">{{ __('support::report-pdf.on-demand.form-description') }}</p>
        </div>
    </x-filament::section>
@endunless
