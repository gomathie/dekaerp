<div>
    @php
        $rows = $rows ?? collect();
    @endphp
    <h2>{{ $batch?->name }}</h2>
    <p>{{ $batch?->warehouse?->name }}</p>

    @forelse ($rows as $row)
        <section>
            <h3>{{ $row['product'] }}</h3>
            <p>{{ $row['location'] }} — {{ $row['quantity'] }}</p>
            <ul>
                @foreach ($row['lines'] as $line)
                    <li>
                        {{ $line['delivery'] }}
                        @if (filled($line['customer']))
                            ({{ $line['customer'] }})
                        @endif
                        — {{ $line['quantity'] }}
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p>{{ __('inventories::pick-batches.pick-list.empty') }}</p>
    @endforelse
</div>
