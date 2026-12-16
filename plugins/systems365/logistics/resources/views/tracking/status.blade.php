{{--
    WP-16: the part of the tracking page the server answers. Only what
    TrackingLinks::publicView() hands over; every value is escaped.
--}}
<div class="card">
    <p class="note">{{ $tracking['company'] }}</p>
    <h2>{{ __('logistics::tracking.shipment', ['number' => $tracking['number']]) }}</h2>

    @if (filled($tracking['reference']))
        <p class="note">{{ __('logistics::tracking.reference', ['reference' => $tracking['reference']]) }}</p>
    @endif

    <p class="state state-{{ $tracking['state']->value }}">{{ $tracking['state']->getLabel() }}</p>

    @if ($tracking['eta'])
        <p>{{ __('logistics::tracking.eta', ['date' => $tracking['eta']->translatedFormat('j M Y H:i')]) }}</p>
    @endif

    @if ($tracking['delivered_at'])
        <p class="ok">{{ __('logistics::tracking.delivered-at', ['date' => $tracking['delivered_at']->translatedFormat('j M Y H:i')]) }}</p>
    @endif
</div>

<div class="card">
    <h3>{{ __('logistics::tracking.history') }}</h3>

    @if ($tracking['milestones'] === [])
        <p class="note">{{ __('logistics::tracking.no-history') }}</p>
    @else
        <ol class="milestones">
            @foreach (array_reverse($tracking['milestones']) as $milestone)
                <li>
                    <strong>{{ $milestone['label'] }}</strong><br>
                    <span class="note">{{ $milestone['at']?->translatedFormat('j M Y H:i') }}</span>
                </li>
            @endforeach
        </ol>
    @endif
</div>
