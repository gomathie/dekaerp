{{-- The bar above a shared invoice (invoice parity plan IZ-8): the download button and
     how long the link works. Everything else on the page is the printed
     invoice itself, so nothing here names another customer or record. --}}
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<div style="position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 16px; background: #f3f4f6; border-bottom: 1px solid #e5e7eb; font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 14px; color: #111827;">
    <span>{{ __('accounts::invoice-share.valid-until', ['date' => $expiresAt->translatedFormat('j M Y')]) }}</span>
    <a href="{{ $pdfUrl }}" rel="noreferrer" style="display: inline-block; padding: 8px 14px; border-radius: 6px; background: #1f2937; color: #ffffff; text-decoration: none; font-weight: 600;">
        {{ __('accounts::invoice-share.download') }}
    </a>
</div>
