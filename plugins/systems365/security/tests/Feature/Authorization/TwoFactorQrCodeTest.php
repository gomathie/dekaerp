<?php

use BaconQrCode\Writer;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Systems365\Security\Models\User;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * The two-step sign-in setup shows a QR code drawn by bacon/bacon-qr-code.
 * It reached the project only through nativephp/mobile; removing that
 * package (2027-01-01) removed it too, and the setup screen lost its code
 * with no error anywhere. It is now a direct requirement in composer.json.
 */
it('draws the QR code for the two-step sign-in setup', function (): void {
    expect(class_exists(Writer::class))->toBeTrue();

    $this->actingAs(User::factory()->create());

    $uri = AppAuthentication::make()->generateQrCodeDataUri(AppAuthentication::make()->generateSecret());

    expect($uri)->toStartWith('data:image/');
});
