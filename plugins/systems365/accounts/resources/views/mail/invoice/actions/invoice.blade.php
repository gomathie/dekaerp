<x-support::emails.layout>
    <div class="breadcrumb">
        <p>{{ $payload['record_name'] }}</p>
    </div>

    {{-- IZ-4 (invoice parity plan): the amount, number and dates first, as Zoho's
         invoice email shows them. Every value is escaped. --}}
    @if (! empty($payload['summary']))
        @php($card = 'accounts::filament/resources/invoice/actions/print-and-send.card')
        <table class="invoice-card" role="presentation" cellpadding="0" cellspacing="0">
            <tr>
                <td class="invoice-card-head" colspan="2">
                    @isset($payload['summary']['company'])
                        <div class="invoice-card-company">{{ $payload['summary']['company'] }}</div>
                    @endisset
                    <div class="invoice-card-title">{{ __($card.'.invoice', ['number' => $payload['summary']['number'] ?? '']) }}</div>
                </td>
            </tr>
            <tr>
                <td class="invoice-card-amount" colspan="2">
                    <div class="invoice-card-label">{{ __(isset($payload['summary']['balance']) ? $card.'.balance' : $card.'.amount') }}</div>
                    <div class="invoice-card-value">{{ $payload['summary']['balance'] ?? $payload['summary']['amount'] ?? '' }}</div>
                </td>
            </tr>
            @isset($payload['summary']['invoice_date'])
                <tr>
                    <td class="invoice-card-key">{{ __($card.'.invoice-date') }}</td>
                    <td class="invoice-card-val">{{ $payload['summary']['invoice_date'] }}</td>
                </tr>
            @endisset
            @isset($payload['summary']['due_date'])
                <tr>
                    <td class="invoice-card-key">{{ __($card.'.due-date') }}</td>
                    <td class="invoice-card-val">{{ $payload['summary']['due_date'] }}</td>
                </tr>
            @endisset
        </table>
    @endif

    <div class="notification">
        {!! str($payload['description'])->sanitizeHtml() !!}
    </div>

    @isset($payload['from']['company'])
        <div class="company-info">
            <div class="company-name">{{ $payload['from']['company']['name'] }}</div>
            <p class="company-details">
                {{ $payload['from']['company']['phone'] }} | {{ $payload['from']['company']['email'] }} | <a href="{{ $payload['from']['company']['website'] }}">{{ str_replace(['https://', 'http://'], '', $payload['from']['company']['website']) }}</a>
            </p>
        </div>
    @endisset
</x-support::emails.layout>

<style>
    .breadcrumb {
        font-size: 14px;
        margin-bottom: 20px;
        border-bottom: 1px solid rgb(204, 204, 204);
        padding-bottom: 10px;
        display: flex;
        align-items: center;
    }

    .breadcrumb p {
        font-weight: bold;
        margin: 0;
        margin-left: 10px;
    }

    .view-button {
        display: inline-block;
        padding: 5px 10px;
        font-size: 12px;
        font-weight: bold;
        color: #fff;
        background-color: #007bff;
        border-radius: 3px;
        text-decoration: none;
    }

    .view-button:hover {
        background-color: #0056b3;
    }

    .invoice-card {
        width: 100%;
        max-width: 480px;
        border: 1px solid rgb(226, 232, 240);
        border-radius: 6px;
        border-collapse: separate;
        margin: 16px 0;
        font-size: 13px;
        color: #333;
    }

    .invoice-card td {
        padding: 6px 14px;
    }

    .invoice-card-head {
        padding-top: 14px !important;
    }

    .invoice-card-company {
        color: #666;
    }

    .invoice-card-title {
        font-size: 15px;
        font-weight: bold;
    }

    .invoice-card-amount {
        background: rgb(255, 247, 237);
        padding: 12px 14px !important;
    }

    .invoice-card-label {
        color: #666;
        font-size: 12px;
    }

    .invoice-card-value {
        font-size: 20px;
        font-weight: bold;
        color: #111;
    }

    .invoice-card-key {
        color: #666;
        width: 45%;
    }

    .invoice-card-val {
        text-align: right;
    }

    .notification {
        margin: 20px 0;
        color: #555;
        font-size: 13px;
    }


    .company-info {
        font-size: 13px;
        color: #666;
        border-top: 1px solid rgb(204, 204, 204);
        padding-top: 10px;
    }

    .company-name {
        font-weight: bold;
        margin-bottom: 5px;
    }

    .company-details {
        margin: 0;
    }
</style>
