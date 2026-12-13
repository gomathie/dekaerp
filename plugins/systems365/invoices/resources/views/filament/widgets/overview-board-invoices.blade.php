{{-- Invoices & bills on the Overview board: paid, open and overdue, then the
     invoices to act on. Shared by the All and group layouts (DB-10). --}}
<section class="ovb-panel" aria-label="{{ $invoices['label'] }}" x-data="{ tab: '{{ ($invoices['list']['tabs']['overdue']['count'] ?? 0) > 0 ? 'overdue' : 'open' }}' }">
    <div class="ovb-panel__head">
        <h3 class="ovb-panel__title">{{ $invoices['label'] }}</h3>
        @if ($invoices['url'])
            <a class="ovb-panel__link" href="{{ $invoices['url'] }}" wire:navigate>{{ __('invoices::filament/pages/overview.modules.open') }} ›</a>
        @endif
    </div>

    <div class="ovb-split">
        @foreach ($invoices['split'] as $part)
            <div>
                <div class="ovb-lbl">{{ $part['label'] }}</div>
                <div class="ovb-val" @if ($part['tone'] === 'danger' && $part['percent'] > 0) style="color: var(--danger-600)" @endif>{{ $part['value'] }}</div>
                <div class="ovb-pct">{{ $part['percent'] }}%</div>
            </div>
        @endforeach
    </div>
    <div class="ovb-stack" aria-hidden="true">
        @foreach ($invoices['split'] as $part)
            @if ($part['percent'] > 0)
                <span style="flex: {{ $part['percent'] }}; background: var(--{{ $part['tone'] }}-500)"></span>
            @endif
        @endforeach
    </div>
    @if (filled($invoices['detail'] ?? null))
        <p class="ovb-split-detail">{{ $invoices['detail'] }}</p>
    @endif

    <div class="ovb-tabs" role="group" aria-label="{{ __('invoices::filament/pages/overview.board.show') }}">
        @foreach ($invoices['list']['tabs'] as $key => $tab)
            <button type="button" x-on:click="tab = '{{ $key }}'" x-bind:aria-pressed="tab === '{{ $key }}'">{{ $tab['label'] }}<span class="ovb-n">{{ $tab['count'] }}</span></button>
        @endforeach
    </div>

    @foreach ($invoices['list']['rows'] as $key => $rows)
        <div x-show="tab === '{{ $key }}'" @if ($key !== 'overdue') x-cloak @endif style="overflow-x: auto">
            @if ($rows === [])
                <p class="ovb-empty">{{ __('invoices::filament/pages/overview.board.nothing') }}</p>
            @else
                <table class="ovb-table">
                    <thead><tr><th>{{ __('invoices::filament/pages/overview.board.customer') }}</th><th>{{ __('invoices::filament/pages/overview.board.due') }}</th><th class="r">{{ $invoices['list']['currency'] }}</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>@if ($row['url'])<a href="{{ $row['url'] }}" wire:navigate>{{ $row['name'] }}</a>@else{{ $row['name'] }}@endif</td>
                                <td @class(['ovb-late' => $row['late']])>{{ $row['detail'] }}</td>
                                <td class="r">{{ $row['amount'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endforeach
</section>
