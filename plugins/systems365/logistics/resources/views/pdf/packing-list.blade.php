<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style type="text/css">
        * { font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif; }
        body { margin: 0; color: #2f3640; font-size: 11px; line-height: 1.45; }
        h1 { margin: 0; color: #1a4587; font-size: 24px; }
        h2 { margin: 20px 0 8px; padding-bottom: 5px; border-bottom: 2px solid #1a4587; color: #1a4587; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px; text-align: {{ $isRtl ? 'right' : 'left' }}; vertical-align: top; }
        th { background: #1a4587; color: #ffffff; font-weight: bold; }
        .letterhead { margin-bottom: 22px; }
        .company { width: 58%; }
        .document { width: 42%; text-align: {{ $isRtl ? 'left' : 'right' }}; }
        .company-name { color: #1a4587; font-size: 22px; font-weight: bold; }
        .meta td { border: 1px solid #d9dee5; }
        .label { color: #667085; font-size: 9px; text-transform: uppercase; }
        .value { margin-top: 2px; font-weight: bold; }
        .cargo td { border-bottom: 1px solid #e4e7ec; }
        .totals td { border-top: 2px solid #1a4587; font-weight: bold; }
        .muted { color: #667085; }
        .warning { color: #b54708; font-weight: bold; }
        .signature td { width: 33.33%; height: 70px; border: 1px solid #98a2b3; vertical-align: bottom; }
    </style>
</head>
<body>
    @php
        $company = $record->company;
        $companyAddress = $company->partner;
        $empty = __('logistics::documents/waybill.empty');
        $number = fn ($value, int $decimals = 3): string => $value === null ? $empty : number_format((float) $value, $decimals);
        $anyOverMaximum = false;
    @endphp

    <table class="letterhead">
        <tr>
            <td class="company">
                <div class="company-name">{{ $company->name }}</div>
                @if ($companyAddress)
                    <div>{{ collect([$companyAddress->street1, $companyAddress->street2])->filter()->join(', ') }}</div>
                    <div>{{ collect([$companyAddress->city, $companyAddress->state?->name, $companyAddress->zip])->filter()->join(', ') }}</div>
                    <div>{{ $companyAddress->country?->name }}</div>
                @endif
                @if ($company->phone)<div>{{ $company->phone }}</div>@endif
            </td>
            <td class="document">
                <h1>{{ __('logistics::parcels.packing-list.title') }}</h1>
                <div><strong>{{ $record->name }}</strong></div>
                @if ($record->waybill_no)<div>{{ __('logistics::documents/waybill.title') }}: {{ $record->waybill_no }}</div>@endif
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td><div class="label">{{ __('logistics::documents/waybill.labels.customer') }}</div><div class="value">{{ $record->customer?->name ?? $empty }}</div></td>
            <td><div class="label">{{ __('logistics::documents/waybill.labels.customer-reference') }}</div><div class="value">{{ $record->customer_reference ?: $empty }}</div></td>
            <td>
                <div class="label">{{ __('logistics::documents/waybill.labels.recipient') }}</div>
                <div class="value">{{ $record->deliveryAddress?->name ?? $record->destination_label ?? $empty }}</div>
                @if ($record->deliveryAddress)
                    <div>{{ collect([$record->deliveryAddress->street1, $record->deliveryAddress->city, $record->deliveryAddress->country?->name])->filter()->join(', ') }}</div>
                @endif
            </td>
        </tr>
    </table>

    <h2>{{ __('logistics::parcels.packing-list.packages') }}</h2>
    <table class="cargo">
        <thead>
            <tr>
                <th>{{ __('logistics::documents/waybill.labels.description') }}</th>
                <th>{{ __('logistics::documents/waybill.labels.package-type') }}</th>
                <th>{{ __('logistics::documents/waybill.labels.quantity') }}</th>
                <th>{{ __('logistics::parcels.packing-list.size') }}</th>
                <th>{{ __('logistics::documents/waybill.labels.weight') }}</th>
                <th>{{ __('logistics::documents/waybill.labels.volume') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($record->lines as $line)
                @php($overMaximum = $line->exceedsPackageMaximum())
                @php($anyOverMaximum = $anyOverMaximum || $overMaximum)
                <tr>
                    {{-- A confidential shipment never names its goods on paper (same rule as the waybill). --}}
                    <td>{{ $record->is_confidential ? ($record->confidential_description ?: __('logistics::documents/waybill.confidential-goods')) : $line->description }}</td>
                    <td>{{ $line->packageType?->name ?? $empty }}</td>
                    <td>{{ $number($line->quantity) }}</td>
                    <td>{{ $line->length_cm !== null && $line->width_cm !== null && $line->height_cm !== null ? $number($line->length_cm, 1).' × '.$number($line->width_cm, 1).' × '.$number($line->height_cm, 1).' cm' : $empty }}</td>
                    <td @class(['warning' => $overMaximum])>{{ $number($line->weight_kg) }}@if ($overMaximum) *@endif</td>
                    <td>{{ $number($line->volume_m3) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ $empty }}</td></tr>
            @endforelse
        </tbody>
        <tbody class="totals">
            <tr>
                <td colspan="2">{{ __('logistics::parcels.packing-list.total') }}</td>
                <td>{{ $number($record->lines->sum(fn ($line) => (float) $line->quantity)) }}</td>
                <td></td>
                <td>{{ $number($record->lines->sum(fn ($line) => (float) $line->weight_kg)) }}</td>
                <td>{{ $number($record->lines->sum(fn ($line) => (float) $line->volume_m3)) }}</td>
            </tr>
        </tbody>
    </table>

    @if ($anyOverMaximum)
        <p class="warning">* {{ __('logistics::parcels.packing-list.over-maximum-note') }}</p>
    @endif

    <h2>{{ __('logistics::documents/waybill.labels.signature') }}</h2>
    <table class="signature">
        <tr>
            <td>{{ __('logistics::parcels.packing-list.packed-by') }}</td>
            <td>{{ __('logistics::parcels.packing-list.checked-by') }}</td>
            <td>{{ __('logistics::documents/waybill.labels.date') }}</td>
        </tr>
    </table>
</body>
</html>
