<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('customer-messages::messages.unsubscribe.title') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; background: #f4f4f5; font-family: Arial, Helvetica, sans-serif; color: #18181b; }
        main { max-width: 420px; width: 100%; background: #fff; border-radius: 12px; padding: 32px 28px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        h1 { font-size: 20px; margin: 0 0 12px; }
        p { margin: 0 0 20px; line-height: 1.5; color: #52525b; }
        button { border: 0; border-radius: 8px; padding: 12px 20px; font-size: 15px; font-weight: 600; background: #f59e0b; color: #fff; cursor: pointer; }
        button:focus-visible { outline: 3px solid #18181b; outline-offset: 2px; }
    </style>
</head>
<body>
    <main>
        @if ($done)
            <h1>{{ __('customer-messages::messages.unsubscribe.done-title') }}</h1>
            <p>{{ __('customer-messages::messages.unsubscribe.done-body', ['company' => $companyName]) }}</p>
        @else
            <h1>{{ __('customer-messages::messages.unsubscribe.title') }}</h1>
            <p>{{ __('customer-messages::messages.unsubscribe.body', ['company' => $companyName]) }}</p>
            <form method="POST" action="{{ $action }}">
                @csrf
                <button type="submit">{{ __('customer-messages::messages.unsubscribe.button') }}</button>
            </form>
        @endif
    </main>
</body>
</html>
