# Barcode Plugin

Barcode is a mobile-first web screen for inventory operations. It supports:

- barcode dashboard at `/admin/barcode`
- dedicated barcode login at `/admin/barcode/login`
- operation type listing
- transfer listing
- operation counting flow
- inventory adjustments
- web scanner using bundled `html5-qrcode`

It is a plain web page in the phone's browser. DEKA's phone app is a
separate Expo app that talks to the API; `nativephp/mobile` was removed on
2026-12-31 (owner decision) together with the native-shell branches of this
plugin (native header, native sidebar, Edge UI payload, `NativeApp`).

## Prerequisites

- `inventories` plugin
- `manufacturing` plugin
- Filament admin panel

## Installation

```bash
php artisan barcode:install --no-interaction
php artisan filament:assets --no-interaction
```

The provider `Systems365\Barcode\BarcodeServiceProvider` is registered in
`bootstrap/providers.php`.

## Routes

- `/barcode`
- `/admin/barcode/login`
- `/admin/barcode`
- `/admin/barcode/operations/{operationType}`
- `/admin/barcode/operations/{operationType}/transfers/{operation}`
- `/admin/barcode/adjustments`

## Scanner

The scanner is the bundled `html5-qrcode`, served locally from
`plugins/systems365/barcode/resources/dist/html5-qrcode.min.js`. The browser
asks for camera permission; the page must be served over HTTPS.

## nativephp-remote

The layout still prints `<x-nativephp-remote::bridge-scripts />` from the
`aureuserp/nativephp-remote` package (namespace `Webkul\NativephpRemote`).
That package does not depend on `nativephp/mobile`; outside a native shell its
script does nothing. Remove it only as its own change.
