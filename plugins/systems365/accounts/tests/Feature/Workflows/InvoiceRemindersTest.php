<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices;
use Systems365\Account\Jobs\SendInvoiceReminder;
use Systems365\Account\Mail\Invoice\Actions\InvoiceEmail;
use Systems365\Account\Models\CompanySetting;
use Systems365\Account\Models\InvoiceReminder;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceReminders;
use Systems365\Account\Services\MoveWorkflow;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Role;
use Systems365\Security\Services\TenantRoleAssigner;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\EmailService;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    DB::table('plugins')->where('name', 'accounts')->update(['is_installed' => true, 'is_active' => true]);
    Package::$plugins = Plugin::all()->keyBy('name');
    AccountHelper::actingAsAdmin();
    DB::table('company_plugin')->updateOrInsert([
        'company_id' => AccountHelper::company()->id,
        'plugin_id'  => DB::table('plugins')->where('name', 'accounts')->value('id'),
    ]);
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    Mail::fake();
    Queue::fake();
});

function queuedReminderInvoice(int $daysOverdue = 2): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 80);
    $invoice = AccountHelper::post($invoice);
    $invoice->partner->forceFill(['email' => 'reminder-customer@example.com'])->save();
    $invoice->forceFill(['invoice_date_due' => today()->subDays($daysOverdue)])->save();

    return $invoice->refresh();
}

it('queues only eligible rows and deduplicates repeated bulk requests for the day', function () {
    $due = queuedReminderInvoice();
    $today = queuedReminderInvoice(0);
    $noEmail = queuedReminderInvoice();
    $noEmail->partner->forceFill(['email' => null])->save();
    $service = app(InvoiceReminders::class);

    expect($service->queueBatch(collect([$due, $today, $noEmail])))->toBe(['queued' => 1, 'skipped' => 2]);
    $service->queueBatch(collect([$due]));
    expect(InvoiceReminder::withoutGlobalScopes()->count())->toBe(1);
    Queue::assertPushed(SendInvoiceReminder::class, fn (SendInvoiceReminder $job): bool => $job->afterCommit === true);
    Mail::assertNothingSent();
});

it('sends one PDF attachment and does not send again when a queued job is replayed', function () {
    $invoice = queuedReminderInvoice();
    app(InvoiceReminders::class)->queueBatch(collect([$invoice]));
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    $senderId = Auth::id();
    $job = new SendInvoiceReminder($delivery->id);
    $job->handle(app(InvoiceReminders::class));
    $job->handle(app(InvoiceReminders::class));

    Mail::assertSentCount(1);
    Mail::assertSent(InvoiceEmail::class, function (InvoiceEmail $mail): bool {
        $mail->render();

        return count($mail->rawAttachments) === 1
            && str_starts_with($mail->rawAttachments[0]['data'], '%PDF')
            && $mail->rawAttachments[0]['options']['mime'] === 'application/pdf'
            && $mail->payload['to']['address'] === 'reminder-customer@example.com'
            && $mail->payload['from']['address'] === config('mail.from.address');
    });
    expect($delivery->refresh()->status)->toBe('sent')->and(Auth::id())->toBe($senderId);
});

it('refuses more than two hundred selected invoices before queueing any', function () {
    $invoice = queuedReminderInvoice();
    expect(fn () => app(InvoiceReminders::class)->queueBatch(collect(array_fill(0, 201, $invoice))))
        ->toThrow(ValidationException::class, __(InvoiceReminders::LANG.'.limit'));
    expect(InvoiceReminder::withoutGlobalScopes()->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('rechecks payment state immediately before a queued reminder is delivered', function () {
    $invoice = queuedReminderInvoice();
    app(InvoiceReminders::class)->queueBatch(collect([$invoice]));
    AccountHelper::bankJournal();
    AccountHelper::pay($invoice);
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    app(InvoiceReminders::class)->deliver($delivery->id);

    expect($delivery->refresh()->status)->toBe('skipped');
    Mail::assertNothingSent();
});

it('restores the original API guard and forced company after delivering a queued reminder', function () {
    $invoice = queuedReminderInvoice();
    $other = Company::factory()->create();
    $sender = auth()->user();
    Sanctum::actingAs($sender, ['*']);
    $originalContext = app(CompanyContext::class);
    $originalContext->forceActive((int) $other->id);
    app(InvoiceReminders::class)->queueBatch(collect([$invoice]));
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    app(InvoiceReminders::class)->deliver($delivery->id);

    expect(Auth::getDefaultDriver())->toBe('sanctum')
        ->and(Auth::id())->toBe($sender->id)
        ->and(app(CompanyContext::class))->toBe($originalContext)
        ->and(app(CompanyContext::class)->currentId())->toBe((int) $other->id)
        ->and($delivery->refresh()->status)->toBe('sent');
    Mail::assertSentCount(1);
});

it('stops queued reminders when the responsible user is disabled or deleted', function (bool $deleted) {
    $invoice = queuedReminderInvoice();
    app(InvoiceReminders::class)->queueBatch(collect([$invoice]));
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    auth()->user()->forceFill($deleted ? ['deleted_at' => now()] : ['is_active' => false])->saveQuietly();
    app(InvoiceReminders::class)->deliver($delivery->id);

    expect($delivery->refresh()->status)->toBe('skipped');
    Mail::assertNothingSent();
})->with([false, true]);

it('requires invoice update permission again in the reminder service', function () {
    $invoice = queuedReminderInvoice();
    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice']);

    expect(fn () => app(MoveWorkflow::class)->deliverReminder($invoice))
        ->toThrow(ValidationException::class, __(InvoiceReminders::LANG.'.permission'));
    Mail::assertNothingSent();
});

it('stops a queued reminder when its sender loses invoice permissions', function () {
    $invoice = queuedReminderInvoice();
    $sender = FilamentHelper::actingAsCompanyUser(AccountHelper::company(), ['update_account_invoice']);
    app(InvoiceReminders::class)->queueBatch(collect([$invoice]));
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    $sender->permissions()->detach();
    app(InvoiceReminders::class)->deliver($delivery->id);

    expect($delivery->refresh()->status)->toBe('skipped');
    Mail::assertNothingSent();
});

it('stops a queued reminder when its company becomes inactive', function () {
    $invoice = queuedReminderInvoice();
    app(InvoiceReminders::class)->queueBatch(collect([$invoice]));
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    AccountHelper::company()->forceFill(['is_active' => false])->saveQuietly();
    app(InvoiceReminders::class)->deliver($delivery->id);

    expect($delivery->refresh()->status)->toBe('skipped');
    Mail::assertNothingSent();
});

it('keeps reminder opt-in settings separate for every company', function () {
    $companyId = AccountHelper::company()->id;
    $other = Company::factory()->create();
    app(InvoiceReminders::class)->configure($companyId, true, 7);

    expect(CompanySetting::forCompany($companyId)->invoice_reminders_enabled)->toBeTrue()
        ->and(CompanySetting::forCompany($other->id)->invoice_reminders_enabled)->toBeFalse()
        ->and(CompanySetting::forCompany($other->id)->invoice_reminder_days)->toBe(7);
});

it('registers the daily reminder command and leaves every company off by default', function () {
    expect(Artisan::call('invoices:send-reminders'))->toBe(0)
        ->and(InvoiceReminder::withoutGlobalScopes()->count())->toBe(0);
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains((string) ($event->command ?? ''), 'invoices:send-reminders'));
    expect($events)->toHaveCount(1);
    Queue::assertNothingPushed();
});

it('refuses reminder configuration by ordinary users and invalid schedule days', function (int $days) {
    $companyId = AccountHelper::company()->id;
    expect(fn () => app(InvoiceReminders::class)->configure($companyId, true, $days))
        ->toThrow(ValidationException::class, __(InvoiceReminders::LANG.'.days-invalid'));
    FilamentHelper::actingAs(['update_account_invoice']);
    expect(fn () => app(InvoiceReminders::class)->configure($companyId, true, 7))
        ->toThrow(ValidationException::class, __(InvoiceReminders::LANG.'.permission'));
    expect(CompanySetting::forCompany($companyId)->invoice_reminders_enabled)->toBeFalse();
})->with([0, 366]);

it('schedules one automatic reminder at the threshold without chasing older invoices', function () {
    $eligible = queuedReminderInvoice(7);
    queuedReminderInvoice(8);
    $service = app(InvoiceReminders::class);
    $service->configure((int) $eligible->company_id, true, 7);
    $service->queueDue();
    $service->queueDue();

    $deliveries = InvoiceReminder::withoutGlobalScopes()->get();
    expect($deliveries)->toHaveCount(1)
        ->and($deliveries->first()->move_id)->toBe($eligible->id)
        ->and($deliveries->first()->kind)->toBe('automatic');
    $service->deliver($deliveries->first()->id);
    $service->deliver($deliveries->first()->id);
    Mail::assertSentCount(1);
});

it('cancels an automatic reminder when the company disables reminders while it is queued', function () {
    $invoice = queuedReminderInvoice(7);
    $service = app(InvoiceReminders::class);
    $service->configure((int) $invoice->company_id, true, 7);
    $service->queueDue();
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    $service->configure((int) $invoice->company_id, false, 7);
    $service->deliver($delivery->id);

    expect($delivery->refresh()->status)->toBe('skipped');
    Mail::assertNothingSent();
});

it('skips queued reminders after the invoice due date changes', function () {
    $invoice = queuedReminderInvoice();
    app(InvoiceReminders::class)->queueBatch(collect([$invoice]));
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    $invoice->forceFill(['invoice_date_due' => today()->subDays(3)])->save();
    app(InvoiceReminders::class)->deliver($delivery->id);

    expect($delivery->refresh()->status)->toBe('skipped');
    Mail::assertNothingSent();
});

it('keeps transport errors out of the delivery log and permits a known failed attempt to retry', function () {
    $invoice = queuedReminderInvoice();
    app(InvoiceReminders::class)->queueBatch(collect([$invoice]));
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();
    $transport = Mockery::mock(EmailService::class);
    $transport->shouldReceive('send')->once()->andThrow(new RuntimeException('private-transport-token'));
    app()->instance(EmailService::class, $transport);
    expect(fn () => app(InvoiceReminders::class)->deliver($delivery->id))
        ->toThrow(RuntimeException::class, __(InvoiceReminders::LANG.'.failed'));
    expect($delivery->refresh()->failure_reason)->toBe('delivery-failed')
        ->and($delivery->status)->toBe('failed');
    app()->forgetInstance(EmailService::class);
    app(InvoiceReminders::class)->deliver($delivery->id);

    expect($delivery->refresh()->status)->toBe('sent');
    Mail::assertSentCount(1);
});

it('keeps posted invoices undeletable after enabling selection for reminders', function () {
    $invoice = queuedReminderInvoice();
    FilamentHelper::bootAdminPanel();

    Livewire::test(ListInvoices::class)
        ->callTableBulkAction('delete', [$invoice])
        ->assertNotified(__(InvoiceReminders::LANG.'.delete-refused'));

    expect(Move::withoutGlobalScopes()->whereKey($invoice->id)->exists())->toBeTrue();
});

it('offers bulk reminders and saves company reminder settings from the invoice list', function () {
    $invoice = queuedReminderInvoice();
    FilamentHelper::bootAdminPanel();

    Livewire::test(ListInvoices::class)
        ->assertActionVisible('automaticReminders')
        ->callAction('automaticReminders', data: ['enabled' => true, 'days' => 9])
        ->callTableBulkAction('sendReminders', [$invoice]);

    expect(CompanySetting::forCompany((int) $invoice->company_id)->invoice_reminder_days)->toBe(9)
        ->and(InvoiceReminder::withoutGlobalScopes()->count())->toBe(1);
});

it('shows an actionable error when a bulk reminder request is refused', function () {
    $invoice = queuedReminderInvoice();
    $service = Mockery::mock(InvoiceReminders::class);
    $service->shouldReceive('queueBatch')->once()->andThrow(ValidationException::withMessages([
        'records' => __(InvoiceReminders::LANG.'.limit'),
    ]));
    app()->instance(InvoiceReminders::class, $service);
    FilamentHelper::bootAdminPanel();

    Livewire::test(ListInvoices::class)
        ->callTableBulkAction('sendReminders', [$invoice])
        ->assertNotified(__(InvoiceReminders::LANG.'.limit'));

    expect(InvoiceReminder::withoutGlobalScopes()->count())->toBe(0);
    Mail::assertNothingSent();
});

it('lets a Company Admin configure reminders only for their own company', function () {
    $company = AccountHelper::company();
    $other = Company::factory()->create();
    $admin = FilamentHelper::actingAsCompanyUser($company, ['update_account_invoice']);
    $role = Role::query()->firstOrCreate([
        'name'       => Role::COMPANY_ADMIN,
        'guard_name' => 'web',
    ]);
    app(TenantRoleAssigner::class)->sync($admin, [$role->id], [$company->id]);
    app(InvoiceReminders::class)->configure((int) $company->id, true, 10);

    expect(CompanySetting::forCompany((int) $company->id)->invoice_reminders_enabled)->toBeTrue()
        ->and(CompanySetting::forCompany((int) $company->id)->invoice_reminder_user_id)->toBe($admin->id);
    expect(fn () => app(InvoiceReminders::class)->configure((int) $other->id, true, 10))
        ->toThrow(ValidationException::class, __(InvoiceReminders::LANG.'.permission'));
    expect(CompanySetting::forCompany((int) $other->id)->invoice_reminders_enabled)->toBeFalse();
});

it('queues reminders through the customer invoice list in the Invoices module', function () {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    DB::table('company_plugin')->updateOrInsert([
        'company_id' => AccountHelper::company()->id,
        'plugin_id'  => DB::table('plugins')->where('name', 'invoices')->value('id'),
    ]);
    PluginAccess::flush();
    $invoice = queuedReminderInvoice();
    FilamentHelper::actingAsCompanyUser(AccountHelper::company(), ['view_any_invoice_invoice', 'view_invoice_invoice', 'update_invoice_invoice']);

    Livewire::test(Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\ListInvoices::class)
        ->assertActionHidden('automaticReminders')
        ->callTableBulkAction('sendReminders', [$invoice]);

    expect(InvoiceReminder::withoutGlobalScopes()->count())->toBe(1);
    Mail::assertNothingSent();
});
