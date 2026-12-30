<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\PurchaseOrder;
use Systems365\Security\Enums\PermissionType;
use Systems365\Support\Services\IdempotentWrites;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../../Helpers/PurchaseHelper.php';

/**
 * Purchase orders in `GET approvals` and the decision endpoint (mobile app,
 * 2026-12-19). Approve is the web's Confirm, refuse is the web's Cancel.
 */
beforeEach(function (): void {
    // Stock columns on products come with inventories.
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('purchases');
    PluginAccess::flush();

    $this->company = PurchaseHelper::company();
    // Confirming plans the receipt, which needs the company's warehouse.
    $this->warehouse = InventoryHelper::warehouse();
});

function orderWaiting(array $overrides = []): PurchaseOrder
{
    $product = CompanyHelper::asNobody(fn () => PurchaseHelper::product());
    $order = CompanyHelper::asNobody(function () use ($product, $overrides) {
        $order = PurchaseHelper::order(['company_id' => test()->company->id, 'operation_type_id' => test()->warehouse->in_type_id, ...$overrides]);
        PurchaseHelper::line($order, $product, 2, 50);
        PurchaseHelper::compute($order);
        $order->forceFill(['state' => OrderState::TO_APPROVE])->saveQuietly();

        return $order;
    });

    return PurchaseOrder::withoutGlobalScopes()->findOrFail($order->id);
}

/** The app's sign-in: a real token and nobody on the web guard. */
function approverToken(array $permissions = ['update_purchase_purchase::order', 'approve_purchase_purchase::order'], PermissionType $visibility = PermissionType::GLOBAL, array $abilities = ['read', 'write']): string
{
    $user = CompanyHelper::actingAsCompanyUser(test()->company, $permissions);
    $user->forceFill(['resource_permission' => $visibility])->saveQuietly();

    return SecurityHelper::appToken($user, $abilities);
}

function decideOrder(string $token, int $id, array $body, ?string $key = null, ?int $companyId = null): TestResponse
{
    return test()->withToken($token)
        ->withHeaders(array_filter(['X-Company-Id' => (string) ($companyId ?? test()->company->id), 'Idempotency-Key' => $key]))
        ->postJson(route('admin.api.v1.approvals.decide', ['type' => 'purchase_order', 'id' => $id]), $body);
}

it('lists an order waiting for approval with its amount as text', function (): void {
    $order = orderWaiting();

    $item = collect($this->withToken(approverToken())
        ->withHeaders(['X-Company-Id' => (string) $this->company->id])
        ->getJson(route('admin.api.v1.approvals.index'))
        ->assertOk()
        ->json('data'))->firstWhere('id', $order->id);

    expect($item)->toMatchArray([
        'type'    => 'purchase_order',
        'title'   => $order->name,
        'amount'  => '100.00',
        'state'   => 'waiting',
        'actions' => ['approve', 'refuse'],
    ]);
});

it('approves an order once, however often the phone sends it', function (): void {
    $order = orderWaiting();
    $token = approverToken();

    decideOrder($token, $order->id, ['decision' => 'approve'], 'po-1')
        ->assertOk()
        ->assertJsonPath('data.state', 'approved')
        ->assertJsonPath('data.actions', []);

    decideOrder($token, $order->id, ['decision' => 'approve'], 'po-1')->assertOk()->assertJsonPath('data.state', 'approved');
    decideOrder($token, $order->id, ['decision' => 'refuse', 'reason' => 'no'], 'po-1')->assertStatus(409);
    decideOrder($token, $order->id, ['decision' => 'approve'], 'po-2')
        ->assertStatus(422)
        ->assertJsonPath('errors.decision.0', __('support::api.approvals.not-waiting'));

    // The refusal above stored no key.
    expect(DB::table(IdempotentWrites::TABLE)->where('idempotency_key', 'po-2')->exists())->toBeFalse();
});

it('refuses an order with a reason, kept escaped on the order', function (): void {
    $order = orderWaiting();
    $token = approverToken();

    decideOrder($token, $order->id, ['decision' => 'refuse'])->assertStatus(422)->assertJsonValidationErrors('reason');
    decideOrder($token, $order->id, ['decision' => 'refuse', 'reason' => '<b>Too dear</b>'])
        ->assertOk()
        ->assertJsonPath('data.state', 'refused');

    $note = DB::table('chatter_messages')->where('messageable_id', $order->id)->where('type', 'comment')->latest('id')->value('body');

    expect(PurchaseOrder::withoutGlobalScopes()->find($order->id)->state)->toBe(OrderState::CANCELED)
        ->and($note)->toContain('&lt;b&gt;Too dear&lt;/b&gt;')
        ->and($note)->not->toContain('<b>');
});

it('decides nothing for someone who may not approve', function (array $permissions, PermissionType $visibility): void {
    $order = orderWaiting();
    $token = approverToken($permissions, $visibility);

    decideOrder($token, $order->id, ['decision' => 'approve'])->assertForbidden();

    expect(PurchaseOrder::withoutGlobalScopes()->find($order->id)->state)->toBe(OrderState::TO_APPROVE);
})->with([
    'no edit permission'     => [['view_any_purchase_purchase::order', 'approve_purchase_purchase::order'], PermissionType::GLOBAL],
    // Inverted on purpose (UF-047, upstream #1909, owner 2026-12-29): approval
    // is its own permission. It used to be "sees only own records", because
    // Global or Group visibility alone made anyone an approver.
    'no approve permission'  => [['update_purchase_purchase::order'], PermissionType::GLOBAL],
]);

it('answers 404 for another company\'s order and refuses a read-only token', function (): void {
    $other = CompanyHelper::asNobody(fn () => CompanyHelper::company());
    $foreign = orderWaiting();
    DB::table('purchases_orders')->where('id', $foreign->id)->update(['company_id' => $other->id]);

    decideOrder(approverToken(), $foreign->id, ['decision' => 'approve'])->assertNotFound();

    $own = orderWaiting();
    decideOrder(approverToken(abilities: ['read']), $own->id, ['decision' => 'approve'])->assertForbidden();

    expect(PurchaseOrder::withoutGlobalScopes()->find($own->id)->state)->toBe(OrderState::TO_APPROVE);
});

it('answers 404 for a type nobody registered', function (): void {
    $this->withToken(approverToken())
        ->withHeaders(['X-Company-Id' => (string) $this->company->id])
        ->postJson(route('admin.api.v1.approvals.decide', ['type' => 'payroll', 'id' => 1]), ['decision' => 'approve'])
        ->assertNotFound();
});
