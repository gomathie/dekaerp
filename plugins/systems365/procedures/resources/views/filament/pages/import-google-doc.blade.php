{{-- Import from Google Docs (plan 14 Task 10). Titles come from the uploaded
     file and are printed escaped. --}}
<x-filament-panels::page>
    @php
        $lang = 'procedures::google-docs';
        $skipped = array_sum(array_column($preview ?? [], 'skipped'));
    @endphp

    @include('procedures::filament.pages.partials.styles')

    <div class="sop" style="display: grid; gap: 1.25rem; max-width: 46rem;">
        <p class="sop-muted" style="margin: 0;">{{ __($lang.'.lead') }}</p>

        <ol style="margin: 0; padding-inline-start: 1.25rem; list-style: decimal; display: grid; gap: 0.375rem; font-size: 0.9375rem;">
            <li>{{ __($lang.'.how.download') }}</li>
            <li>{{ __($lang.'.how.headings') }}</li>
            <li>{{ __($lang.'.how.upload') }}</li>
        </ol>

        <form wire:submit="check" style="display: grid; gap: 1.25rem;">
            {{ $this->form }}

            <div>
                <x-filament::button type="submit" :color="$preview === null ? 'primary' : 'gray'" wire:target="check,data.file" wire:loading.attr="disabled">
                    {{ __($lang.'.check') }}
                </x-filament::button>
            </div>
        </form>

        @if ($preview !== null)
            <x-filament::section :heading="trans_choice($lang.'.found', count($preview), ['count' => count($preview)])">
                <div data-import-preview style="display: grid; gap: 1rem;">
                    <ul style="margin: 0; padding: 0; list-style: none;">
                        @foreach ($preview as $row)
                            <li style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem; padding: 0.5rem 0; font-size: 0.875rem; border-bottom: 1px solid rgba(127, 127, 127, 0.15);">
                                <span style="font-weight: 500; overflow-wrap: anywhere;">{{ $row['title'] }}</span>
                                <span style="opacity: 0.7;">
                                    {{ trans_choice($lang.'.steps', $row['steps'], ['count' => $row['steps']]) }}
                                    ·
                                    {{ trans_choice($lang.'.photos', $row['photos'], ['count' => $row['photos']]) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    @if ($skipped > 0)
                        <p style="margin: 0; font-size: 0.875rem;">{{ trans_choice($lang.'.skipped', $skipped, ['count' => $skipped]) }}</p>
                    @endif

                    <p class="sop-muted" style="margin: 0; font-size: 0.875rem;">{{ __($lang.'.drafts-only') }}</p>

                    <div>
                        <x-filament::button wire:click="import" wire:target="import" wire:loading.attr="disabled" icon="heroicon-o-arrow-up-tray">
                            {{ trans_choice($lang.'.import', count($preview), ['count' => count($preview)]) }}
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
