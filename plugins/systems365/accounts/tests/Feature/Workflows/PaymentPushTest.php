<?php

use Illuminate\Support\Facades\Queue;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Events\MovePaid;
use Systems365\Account\Models\Move;
use Systems365\Security\Jobs\SendPushNotification;
use Systems365\Security\Models\UserDevice;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';

/**
 * A paid customer invoice alerts the phones of people who may see invoices
 * in its company (2026-12-31); a paid vendor bill alerts nobody.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    config(['services.fcm.service_account' => json_encode(['project_id' => 'deka-test', 'client_email' => 'push@deka-test.iam.gserviceaccount.com', 'private_key' => 'unused'])]);
    Queue::fake([SendPushNotification::class]);
});

function paymentPushPhone(Company $company, array $permissions): int
{
    $user = CompanyHelper::actingAsCompanyUser($company, $permissions);
    UserDevice::query()->create([
        'user_id'    => $user->id, 'company_id' => $company->id, 'platform' => 'android',
        'token_hash' => UserDevice::hashToken('phone-'.$user->id), 'token' => 'phone-'.$user->id, 'last_seen_at' => now(),
    ]);

    return $user->id;
}

/** The event as Accounts raises it; the listener reads only these fields. */
function paidMove(Company $company, MoveType $type): Move
{
    return (new Move)->forceFill(['id' => 987654, 'move_type' => $type, 'company_id' => $company->id, 'name' => 'INV-260001']);
}

it('tells only people who may see invoices that a customer invoice was paid', function (): void {
    $company = Company::factory()->create();
    $clerk = paymentPushPhone($company, []);
    $accountant = paymentPushPhone($company, ['view_any_account_invoice']);
    $invoice = paidMove($company, MoveType::OUT_INVOICE);

    MovePaid::dispatch($invoice);

    Queue::assertPushed(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->type === 'payment'
        && $job->recordId === (string) $invoice->id
        && $job->userIds === [$accountant]
        && ! in_array($clerk, $job->userIds, true));
});

it('tells nobody when a vendor bill is paid', function (): void {
    $company = Company::factory()->create();
    paymentPushPhone($company, ['view_any_account_invoice']);

    MovePaid::dispatch(paidMove($company, MoveType::IN_INVOICE));

    Queue::assertNotPushed(SendPushNotification::class);
});
