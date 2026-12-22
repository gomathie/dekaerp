@php($l = 'water-factory::filament/clusters/water-factory/pages/closing-report')
<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px}td,th{border-bottom:1px solid #ddd}</style></head>
<body>
    <h1 style="font-size:18px">{{ $company->name }} · {{ __($l.'.baggers.title') }}</h1>
    <p>{{ $from }} – {{ $to }}</p>
    @include('water-factory::pdfs.partials.bagger-table', ['rows' => $rows, 'currency' => $currency, 'l' => $l])
</body></html>
