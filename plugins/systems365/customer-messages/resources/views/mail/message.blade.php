<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#18181b;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:8px;padding:28px;font-size:15px;line-height:1.6;">
        {!! nl2br(e($body)) !!}
    </div>

    <p style="max-width:560px;margin:16px auto 0;font-size:12px;color:#71717a;text-align:center;line-height:1.5;">
        {{ __('customer-messages::messages.email.sent-by', ['company' => $companyName]) }}
        @if ($unsubscribeUrl)
            <br>
            <a href="{{ $unsubscribeUrl }}" style="color:#71717a;">{{ __('customer-messages::messages.email.unsubscribe') }}</a>
        @endif
    </p>
</body>
</html>
