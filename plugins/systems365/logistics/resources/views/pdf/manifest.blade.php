<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style type="text/css">
        * { font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif; }
        body { margin: 0; color: #2f3640; font-size: 10.5px; line-height: 1.45; }
        h1 { margin: 0; color: #1a4587; font-size: 22px; }
        h2 { margin: 18px 0 8px; padding-bottom: 5px; border-bottom: 2px solid #1a4587; color: #1a4587; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px; text-align: {{ $isRtl ? 'right' : 'left' }}; vertical-align: top; }
        th { background: #1a4587; color: #ffffff; font-weight: bold; }
        .letterhead { margin-bottom: 18px; }
        .company { width: 58%; }
        .document { width: 42%; text-align: {{ $isRtl ? 'left' : 'right' }}; }
        .company-name { color: #1a4587; font-size: 20px; font-weight: bold; }
        .meta td { border: 1px solid #d9dee5; }
        .label { color: #667085; font-size: 9px; text-transform: uppercase; }
        .value { margin-top: 2px; font-weight: bold; }
        .rows td { border-bottom: 1px solid #e4e7ec; }
        .lines td { padding: 2px 6px; color: #475467; border-bottom: none; }
        .num { text-align: {{ $isRtl ? 'left' : 'right' }}; white-space: nowrap; }
        .totals td { font-weight: bold; border-top: 2px solid #1a4587; }
        .signature td { width: 33.33%; height: 60px; border: 1px solid #98a2b3; vertical-align: bottom; }
    </style>
</head>
<body>
    @php
        $company = $trip->company;
        $companyAddress = $company?->partner;
        $empty = __('logistics::documents/manifest.empty');
        $t = fn (string $key) => __('logistics::documents/manifest.labels.'.$key);
        $shipmentNames = $shipments->pluck('name', 'id');
    @endphp

    <table class="letterhead">
        <tr>
            <td class="company">
                <div class="company-name">{{ $company?->name }}</div>
                @if ($companyAddress)
                    <div>{{ collect([$companyAddress->street1, $companyAddress->street2])->filter()->join(', ') }}</div>
                    <div>{{ collect([$companyAddress->city, $companyAddress->state?->name, $companyAddress->zip])->filter()->join(', ') }}</div>
                    <div>{{ $companyAddress->country?->name }}</div>
                @endif
            </td>
            <td class="document">
                <h1>{{ __('logistics::documents/manifest.title') }}</h1>
                <div><strong>{{ $trip->name }}</strong></div>
                <div>{{ now()->format('Y-m-d H:i') }}</div>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td><div class="label">{{ $t('vehicle') }}</div><div class="value">{{ $trip->vehicle?->registration_no ?? $empty }}</div></td>
            <td><div class="label">{{ $t('trailer') }}</div><div class="value">{{ $trip->trailer?->registration_no ?? $empty }}</div></td>
            <td><div class="label">{{ $t('driver') }}</div><div class="value">{{ $trip->driver?->name ?? $empty }}</div></td>
            <td><div class="label">{{ $t('loading-dock') }}</div><div class="value">{{ $trip->loading_dock ?: $empty }}</div></td>
        </tr>
        <tr>
            <td><div class="label">{{ $t('planned-start') }}</div><div>{{ $trip->planned_start_at?->format('Y-m-d H:i') ?? $empty }}</div></td>
            <td><div class="label">{{ $t('planned-end') }}</div><div>{{ $trip->planned_end_at?->format('Y-m-d H:i') ?? $empty }}</div></td>
            <td><div class="label">{{ $t('planned-distance') }}</div><div>{{ $trip->planned_distance_km !== null ? number_format((float) $trip->planned_distance_km, 2).' km' : $empty }}</div></td>
            <td><div class="label">{{ $t('planned-duration') }}</div><div>{{ $trip->planned_duration_minutes !== null ? $trip->planned_duration_minutes.' min' : $empty }}</div></td>
        </tr>
    </table>

    <h2>{{ $t('shipments') }}</h2>
    <table class="rows">
        <thead>
            <tr>
                <th>{{ $t('loading-order') }}</th>
                <th>{{ $t('shipment') }}</th>
                <th>{{ $t('customer') }}</th>
                <th>{{ $t('destination') }}</th>
                <th class="num">{{ $t('packages') }}</th>
                <th class="num">{{ $t('weight') }}</th>
                <th class="num">{{ $t('volume') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($shipments as $shipment)
                <tr>
                    <td>{{ $shipment->loading_sequence ?? $empty }}</td>
                    <td>{{ $shipment->name }}</td>
                    <td>{{ $shipment->customer?->name ?? $empty }}</td>
                    <td>{{ $shipment->destination_label ?: $empty }}</td>
                    <td class="num">{{ (int) $shipment->total_packages }}</td>
                    <td class="num">{{ number_format((float) $shipment->total_weight_kg, 2) }}</td>
                    <td class="num">{{ number_format((float) $shipment->total_volume_m3, 3) }}</td>
                </tr>
                {{-- A confidential shipment shows its cover description, as the waybill does. --}}
                @if ($shipment->is_confidential)
                    <tr class="lines"><td></td><td colspan="6">{{ $shipment->confidential_description ?: __('logistics::documents/waybill.confidential-goods') }}</td></tr>
                @else
                    @foreach ($shipment->lines as $line)
                        <tr class="lines">
                            <td></td>
                            <td colspan="3">{{ $line->description }}@if ($line->packageType) ({{ $line->packageType->name }})@endif</td>
                            <td class="num">{{ rtrim(rtrim(number_format((float) $line->quantity, 3), '0'), '.') }}</td>
                            <td class="num">{{ $line->weight_kg !== null ? number_format((float) $line->weight_kg, 2) : '' }}</td>
                            <td class="num">{{ $line->volume_m3 !== null ? number_format((float) $line->volume_m3, 3) : '' }}</td>
                        </tr>
                    @endforeach
                @endif
            @empty
                <tr><td colspan="7">{{ $t('no-shipments') }}</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="totals">
                <td colspan="4">{{ $t('total') }}</td>
                <td class="num">{{ (int) $shipments->sum('total_packages') }}</td>
                <td class="num">{{ number_format((float) $shipments->sum('total_weight_kg'), 2) }}</td>
                <td class="num">{{ number_format((float) $shipments->sum('total_volume_m3'), 3) }}</td>
            </tr>
        </tfoot>
    </table>

    <h2>{{ $t('stops') }}</h2>
    <table class="rows">
        <thead>
            <tr>
                <th>#</th>
                <th>{{ $t('stop-type') }}</th>
                <th>{{ $t('shipment') }}</th>
                <th>{{ $t('place') }}</th>
                <th class="num">{{ $t('leg-distance') }}</th>
                <th>{{ $t('eta') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stops as $stop)
                @php
                    $place = $stop->type === \Systems365\Logistics\Enums\StopType::PICKUP
                        ? $stop->shipment?->origin_label
                        : $stop->shipment?->destination_label;
                @endphp
                <tr>
                    <td>{{ $stop->sequence }}</td>
                    <td>{{ $stop->type?->getLabel() }}</td>
                    <td>{{ $shipmentNames[$stop->shipment_id] ?? $stop->shipment?->name ?? $empty }}</td>
                    <td>{{ $place ?: $empty }}</td>
                    <td class="num">{{ $stop->distance_km !== null ? number_format((float) $stop->distance_km, 2).' km' : '' }}</td>
                    <td>{{ $stop->planned_arrival_at?->format('Y-m-d H:i') ?? $empty }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ $t('no-stops') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ $t('signatures') }}</h2>
    <table class="signature">
        <tr>
            <td>{{ $t('loaded-by') }}</td>
            <td>{{ $t('driver') }}</td>
            <td>{{ $t('checked-by') }}</td>
        </tr>
    </table>
</body>
</html>
