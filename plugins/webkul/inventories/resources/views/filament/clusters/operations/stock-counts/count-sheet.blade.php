@php
    $lang = 'inventories::filament/clusters/operations/resources/stock-count.sheet';
    $rtl = in_array(app()->getLocale(), ['ar'], true);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style type="text/css">
        body, table, th, td, div, span, p, strong {
            font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif !important;
        }

        body {
            font-size: 12px;
            color: #222222;
            margin: 0;
        }

        h1 {
            font-size: 18px;
            margin: 0 0 4px;
        }

        .meta {
            width: 100%;
            margin-bottom: 16px;
            color: #555555;
        }

        .meta td {
            padding: 2px 0;
        }

        table.lines {
            width: 100%;
            border-collapse: collapse;
        }

        table.lines th {
            background: #f1f3f5;
            text-align: {{ $rtl ? 'right' : 'left' }};
            padding: 6px;
            border: 1px solid #cfd4da;
            font-size: 11px;
        }

        table.lines td {
            padding: 8px 6px;
            border: 1px solid #cfd4da;
            vertical-align: top;
        }

        .count-box {
            width: 90px;
        }

        .signature {
            margin-top: 28px;
            width: 100%;
        }

        .signature td {
            padding-top: 28px;
            border-top: 1px solid #999999;
            width: 45%;
        }
    </style>
</head>
<body>
    <h1>{{ __($lang.'.title') }} {{ $count->name }}</h1>

    <table class="meta">
        <tr>
            <td><strong>{{ __($lang.'.location') }}:</strong> {{ $count->location?->full_name }}</td>
            <td><strong>{{ __($lang.'.counter') }}:</strong> {{ $count->counter?->name ?? '—' }}</td>
            <td><strong>{{ __($lang.'.date') }}:</strong> {{ $count->scheduled_at?->format('Y-m-d') ?? '—' }}</td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th>{{ __($lang.'.place') }}</th>
                <th>{{ __($lang.'.product') }}</th>
                <th>{{ __($lang.'.lot') }}</th>
                <th>{{ __($lang.'.unit') }}</th>
                <th class="count-box">{{ __($lang.'.counted') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($count->lines->sortBy(fn ($line) => [$line->location?->full_name, $line->product?->name]) as $line)
                <tr>
                    <td>{{ $line->location?->full_name }}</td>
                    <td>{{ $line->product?->name }}</td>
                    <td>{{ $line->lot?->name ?? '' }}</td>
                    <td>{{ $line->product?->uom?->name }}</td>
                    <td class="count-box">&nbsp;</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">{{ __($lang.'.empty') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signature">
        <tr>
            <td>{{ __($lang.'.counted-by') }}</td>
            <td style="width: 10%; border-top: none;"></td>
            <td>{{ __($lang.'.checked-by') }}</td>
        </tr>
    </table>
</body>
</html>
