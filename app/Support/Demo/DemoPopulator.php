<?php

namespace App\Support\Demo;

use App\Support\Demo\Profiles\DemoProfile;
use App\Support\Demo\Profiles\WaterProfile;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\PaymentRegister;
use Systems365\Account\Services\AccountingSetupService;
use Systems365\Account\Services\CreditNoteFromInvoice;
use Systems365\Account\Services\ExpenseRecorder;
use Systems365\Account\Services\PaymentWaysProvisioner;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Inventory\Services\CompanyWarehouseProvisioner;
use Systems365\Inventory\Services\ProductStock;
use Systems365\Partner\Enums\AccountType as PartnerAccountType;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Product\Enums\ProductType;
use Systems365\Product\Models\Category;
use Systems365\Product\Services\CompanyCategoryProvisioner;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdministratorInviter;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Security\Services\TenantRoleAssigner;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\UOM;
use Systems365\Support\Services\CompanyContext;
use Throwable;

/**
 * The demo company's sample data (owner decision 2026-12-26).
 *
 * Why it is built this way: visitors log in to the demo with full Company
 * Admin rights, so the figures they see must behave like real ones. Every
 * document is therefore made by the same services a person uses (sales
 * confirm and invoice, goods received, expense recorder, shift submit,
 * fleet log, booking service...), never inserted into tables, so numbering,
 * journal entries and stock agree. Each section runs in its own
 * transaction, as the demo user, inside the demo company; a section that a
 * service refuses rolls back alone and is reported, the rest go on.
 *
 * Idempotent: each section first looks for its own markers (names, a
 * DEMO- reference) and adds nothing that is already there.
 */
class DemoPopulator
{
    public const REF = 'DEMO-';

    /**
     * Every section there is, in run order. A profile picks its own from
     * these (DemoProfile::sections()).
     *
     * @var list<string>
     */
    public const SECTIONS = [
        'grants', 'user', 'accounting', 'taxes', 'contacts', 'products', 'pricelists',
        'sales', 'purchases', 'imports', 'retail', 'stock', 'factory', 'fleet',
        'logistics', 'hr', 'procedures', 'projects', 'projectbilling', 'bank', 'recurring', 'bookings',
        'timeoff', 'letters', 'messages', 'followups',
    ];

    protected Company $company;

    protected DemoProfile $profile;

    protected ?User $user = null;

    /** @var array<string, array{status: string, message: string}> */
    protected array $report = [];

    /**
     * @param  list<string>  $only
     * @return array<string, array{status: string, message: string}>
     */
    public function run(Company $company, ?string $grantAs = null, array $only = [], ?DemoProfile $profile = null): array
    {
        $this->company = $company;
        $this->profile = $profile ?? new WaterProfile;
        $this->user = null;
        $this->report = [];

        // Refuse mismatched demo companies before any section can write:
        // otherwise country-specific sample amounts and taxes would be wrong.
        $requirements = $this->profile->extras()['company_requirements'] ?? [];
        if (($requirements['account_type'] ?? $company->account_type) !== $company->account_type
            || (isset($requirements['name']) && mb_strtolower(trim((string) $company->name)) !== mb_strtolower($requirements['name']))
            || (isset($requirements['country']) && $company->country?->code !== $requirements['country'])
            || (isset($requirements['currency']) && $company->currency?->name !== $requirements['currency'])) {
            return ['all' => ['status' => 'failed', 'message' => 'This demo profile requires its named commercial company with the configured country and currency; nothing was written.']];
        }

        // AdminPanelProvider caps every boot at 300 seconds, console included.
        // A full demo (six months of sales, deliveries, bills, shifts) runs
        // longer and was cut off half way; like the Zoho import, this one-off
        // staff command lifts the cap for its own run.
        set_time_limit(0);

        // A read-only company (trial ended, invoice overdue) refuses every
        // write; the guard is protected and never forced (AGENTS.md).
        if ($this->isReadOnly()) {
            return ['all' => ['status' => 'failed', 'message' => 'The company is read-only (trial ended or invoice overdue). Extend it first; nothing was written.']];
        }

        $own = array_values(array_intersect(self::SECTIONS, $this->profile->sections()));
        $sections = $only === [] ? $own : array_values(array_intersect($own, $only));

        foreach ($sections as $section) {
            if ($section === 'grants') {
                $this->section('grants', fn (): string => $this->grants($grantAs), withUser: false);

                continue;
            }

            if ($section === 'user') {
                $this->section('user', fn (): string => $this->demoUser(), withUser: false);

                continue;
            }

            // Only a login that is a member of this company: another
            // profile's login must never write here.
            $this->user ??= $this->findDemoUser(memberOnly: true);

            if (! $this->user) {
                $this->report[$section] = ['status' => 'skipped', 'message' => 'No demo user yet: run the "user" section first.'];

                continue;
            }

            if (($this->profile->extras()['exclusive_admin_login'] ?? false) && ! $this->isExclusiveDemoAdmin($this->user)) {
                $this->report[$section] = ['status' => 'failed', 'message' => 'The demo login must be an active Company Admin of this company only, with no platform roles or direct permissions.'];

                continue;
            }

            $this->section($section, fn (): string => $this->{$section}());
        }

        Auth::guard('web')->forgetUser();

        return $this->report;
    }

    /**
     * One section: its own transaction, inside the company, as the demo
     * user. A refusal is reported, never bypassed.
     */
    protected function section(string $name, Closure $work, bool $withUser = true): void
    {
        try {
            if ($withUser) {
                Auth::shouldUse('web');
                Auth::guard('web')->setUser($this->user);
            }

            $message = app(CompanyContext::class)->runFor(
                (int) $this->company->getKey(),
                fn (): string => DB::transaction($work),
            );

            $this->report[$name] = [
                'status'  => str_starts_with($message, 'skipped:') ? 'skipped' : 'done',
                'message' => trim(Str::after($message, 'skipped:')),
            ];
        } catch (Throwable $exception) {
            report($exception);

            $this->report[$name] = ['status' => 'failed', 'message' => class_basename($exception).': '.Str::limit($exception->getMessage(), 300)];
        }
    }

    protected function isReadOnly(): bool
    {
        $lifecycle = 'Systems365\PlatformBilling\Services\SubscriptionLifecycle';

        return class_exists($lifecycle) && app($lifecycle)->isReadOnly($this->company);
    }

    public function installedPlugin(string $plugin): bool
    {
        return $this->installed($plugin);
    }

    protected function installed(string $plugin): bool
    {
        return Package::isPluginInstalled($plugin);
    }

    protected function cid(): int
    {
        return (int) $this->company->getKey();
    }

    // ----------------------------------------------------------------- grants

    /**
     * Adds every installed module to the company's grants, never removes
     * one. Grants are a platform decision, so the service asks for an
     * active Super Admin (it refuses anyone else).
     */
    protected function grants(?string $grantAs): string
    {
        if ($grantAs === null) {
            return 'skipped: pass --grant-as=<Super Admin email> to grant every installed module.';
        }

        $actor = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($grantAs)])->first();

        if (! $actor) {
            throw new \RuntimeException('No user with that email.');
        }

        $service = app(PluginEntitlementService::class);
        $current = $service->grantedPluginIds($this->cid());
        $installed = Plugin::query()->where('is_installed', true)->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $missing = array_values(array_diff($installed, $current));

        if ($missing === []) {
            return 'skipped: every installed module is already granted.';
        }

        $service->syncForCompany($this->company, array_values(array_unique([...$current, ...$installed])), $actor);
        PluginAccess::flush();

        return 'granted '.count($missing).' module(s).';
    }

    // ------------------------------------------------------------- demo user

    public function demoEmail(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';

        return $this->profile->loginName().'@'.$host;
    }

    public function findDemoUser(bool $memberOnly = false): ?User
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($this->demoEmail())])
            ->when($memberOnly, fn ($query) => $query->whereHas('allowedCompanies', fn ($companies) => $companies->where('companies.id', $this->cid())))
            ->first();
    }

    /**
     * The shared demo login: Company Admin plus the configured business
     * role, member of this company only, no platform role. Its password is
     * random and shown to nobody; the owner sets one from Users and logins.
     */
    protected function demoUser(): string
    {
        if ($existing = $this->findDemoUser()) {
            // One login per demo company (plan 06): a login already used by
            // another company is refused, never added to this one.
            if (! $existing->allowedCompanies()->where('companies.id', $this->cid())->exists()) {
                throw new \RuntimeException('The login '.$this->demoEmail().' belongs to another company. Choose another --profile.');
            }

            if (($this->profile->extras()['exclusive_admin_login'] ?? false) && ! $this->isExclusiveDemoAdmin($existing)) {
                throw new \RuntimeException('The demo login must be an active Company Admin of this company only, with no platform roles or direct permissions.');
            }

            $this->user = $existing;

            return 'skipped: the demo user already exists.';
        }

        $roleIds = CompanyAdministratorInviter::administratorRoleIds();

        if ($roleIds === []) {
            throw new \RuntimeException('No Company Admin role is configured.');
        }

        $capacity = app(SeatCapacityService::class);
        $companyId = $this->cid();

        $this->user = $capacity->withLockedCompany($companyId, function () use ($capacity, $companyId, $roleIds): User {
            $capacity->assertCanAttachMembership($companyId);

            $user = User::query()->create([
                'name'                 => 'Demo User',
                'email'                => $this->demoEmail(),
                'password'             => Str::random(64),
                'default_company_id'   => $companyId,
                'resource_permission'  => PermissionType::GLOBAL,
                'must_change_password' => false,
            ]);

            $user->allowedCompanies()->sync([$companyId]);

            app(TenantRoleAssigner::class)->sync($user, $roleIds, [$companyId]);

            return $user->refresh();
        });

        return 'created '.$this->demoEmail().' (set its password from Users and logins).';
    }

    protected function isExclusiveDemoAdmin(User $user): bool
    {
        // An existing public login may have been granted another membership
        // or platform role since creation; never use it to populate a demo.
        return $user->is_active && ! $user->trashed()
            && (int) $user->default_company_id === $this->cid()
            && $user->allowedCompanies()->count() === 1
            && $user->allowedCompanies()->where('companies.id', $this->cid())->exists()
            && ! $user->roles()->exists()
            && ! $user->permissions()->exists()
            && $user->isCompanyAdmin($this->cid());
    }

    // ------------------------------------------------------------ accounting

    protected function accounting(): string
    {
        app(AccountingSetupService::class)->setUp($this->company);
        app(PaymentWaysProvisioner::class)->provision($this->company);

        $paymentWay = $this->profile->extras()['payment_way'] ?? null;
        if ($paymentWay && ! $this->journal(JournalType::BANK, $paymentWay['code'])) {
            if (! app(PaymentWaysProvisioner::class)->addWay($this->company, $paymentWay['name'], $paymentWay['code'])) {
                throw new \RuntimeException('The profile payment way requires a bank journal.');
            }
        }

        if (Move::withoutGlobalScopes()->where('company_id', $this->cid())->where('reference', self::REF.'OPENING')->exists()) {
            return 'skipped: opening balances already posted.';
        }

        $general = $this->journal(JournalType::GENERAL);
        $equity = $this->account([AccountType::EQUITY]);

        if (! $general || ! $equity) {
            throw new \RuntimeException('Accounting is not set up for this company (no general journal or equity account).');
        }

        $date = now()->subMonths(6)->startOfMonth();
        $move = Move::query()->create([
            'move_type'   => MoveType::ENTRY,
            'state'       => MoveState::DRAFT,
            'journal_id'  => $general->id,
            'currency_id' => $this->company->currency_id,
            'company_id'  => $this->cid(),
            'date'        => $date->toDateString(),
            'reference'   => self::REF.'OPENING',
            'narration'   => 'Opening balances',
        ]);

        $total = 0;

        foreach ([[JournalType::BANK, null, 85000], [JournalType::CASH, null, 12000], [JournalType::BANK, PaymentWaysProvisioner::MOBILE_MONEY_CODE, 8500]] as [$type, $code, $amount]) {
            $journal = $this->journal($type, $code);

            if (! $journal?->default_account_id) {
                continue;
            }

            $this->entryLine($move, (int) $journal->default_account_id, $amount, 0, 'Opening balance');
            $total += $amount;
        }

        $this->entryLine($move, $equity->id, 0, $total, 'Opening balances');

        AccountFacade::confirmMove($move->refresh());

        return 'chart, payment ways and '.($this->company->currency?->name ?? '').' '.number_format($total).' opening balance posted.';
    }

    protected function entryLine(Move $move, int $accountId, float $debit, float $credit, string $label): MoveLine
    {
        return MoveLine::query()->create([
            'move_id'             => $move->id,
            'journal_id'          => $move->journal_id,
            'account_id'          => $accountId,
            'display_type'        => DisplayType::PRODUCT,
            'name'                => $label,
            'debit'               => $debit,
            'credit'              => $credit,
            'balance'             => $debit - $credit,
            'amount_currency'     => $debit - $credit,
            'currency_id'         => $move->currency_id,
            'company_currency_id' => $move->currency_id,
            'date'                => $move->date,
            'company_id'          => $move->company_id,
            'parent_state'        => MoveState::DRAFT,
        ]);
    }

    public function journal(JournalType $type, ?string $code = null): ?Journal
    {
        return Journal::withoutGlobalScopes()
            ->where('company_id', $this->cid())
            ->where('type', $type)
            ->when($code, fn ($query) => $query->where('code', $code), fn ($query) => $query->where('code', '!=', PaymentWaysProvisioner::MOBILE_MONEY_CODE))
            ->orderBy('id')
            ->first();
    }

    /**
     * @param  list<AccountType>  $types
     */
    public function account(array $types): ?Account
    {
        return Account::withoutGlobalScopes()
            ->whereIn('account_type', array_map(fn (AccountType $type): string => $type->value, $types))
            ->whereExists(fn ($query) => $query->selectRaw('1')
                ->from('accounts_account_companies')
                ->whereColumn('accounts_account_companies.account_id', 'accounts_accounts.id')
                ->where('accounts_account_companies.company_id', $this->cid()))
            ->where(fn ($query) => $query->whereNull('deprecated')->orWhere('deprecated', false))
            ->orderBy('code')
            ->first();
    }

    /**
     * Pays a posted invoice or bill like the Pay window: a payment
     * register over its open lines, then the payments service.
     */
    public function pay(Move $move, float $amount, Carbon $date, JournalType $type = JournalType::BANK, ?string $code = null): void
    {
        $move = $move->refresh();
        $journal = $this->journal($type, $code) ?? $this->journal(JournalType::BANK);

        $register = new PaymentRegister;
        $register->lines = $move->lines;
        $register->company = $move->company;
        $register->currency = $move->currency;
        $register->currency_id = $move->currency_id;
        $register->payment_type = $move->isInbound(true) ? PaymentType::RECEIVE : PaymentType::SEND;
        $register->computeBatches();
        $register->journal_id = $journal->id;
        $register->journal = $journal;
        $register->computePaymentMethodLineId();

        $paymentRegister = PaymentRegister::create([
            'currency_id'                 => $move->currency_id,
            'journal_id'                  => $journal->id,
            'payment_method_line_id'      => $register->payment_method_line_id,
            'company_id'                  => $move->company_id,
            'partner_id'                  => $move->partner_id,
            'payment_type'                => $register->payment_type,
            'payment_date'                => $date->toDateString(),
            'amount'                      => round($amount, 2),
            'installments_mode'           => 'full',
            'payment_difference_handling' => 'open',
            'communication'               => $move->name,
        ]);

        $paymentRegister->lines()->sync($move->paymentTermLines->filter(fn ($line) => ! $line->reconciled)->pluck('id')->all());
        $paymentRegister->refresh();
        $paymentRegister->computeFromLines();
        $paymentRegister->amount = round($amount, 2);
        $paymentRegister->payment_date = $date->toDateString();
        $paymentRegister->save();

        AccountFacade::createPayments($paymentRegister);
    }

    /**
     * A draft invoice or bill takes the date of the order it came from, so
     * six months of history fill the charts.
     */
    public function backdate(Move $move, Carbon $date, int $dueDays = 30): Move
    {
        $move->forceFill([
            'invoice_date'     => $date->toDateString(),
            'date'             => $date->toDateString(),
            'invoice_date_due' => $date->copy()->addDays($dueDays)->toDateString(),
        ])->save();

        return $move->refresh();
    }

    // -------------------------------------------------------------- contacts

    protected function contacts(): string
    {
        $created = 0;

        foreach ([...$this->profile()->customers(), ...$this->profile()->suppliers()] as $row) {
            $created += $this->partner($row[0], $row[1], $row[2]) ? 1 : 0;
        }

        return $created === 0 ? 'skipped: contacts already there.' : "{$created} contact(s) created.";
    }

    /**
     * @return bool Whether it was created.
     */
    protected function partner(string $name, string $city, string $phone): bool
    {
        if ($this->contact($name)) {
            return false;
        }

        Partner::query()->create([
            'name'         => $name,
            'account_type' => PartnerAccountType::COMPANY,
            'email'        => Str::slug($name, '.').'@example.com',
            'phone'        => $phone,
            'city'         => $city,
            'company_id'   => $this->cid(),
            'country_id'   => $this->company->country_id,
        ]);

        return true;
    }

    public function contact(string $name): ?Partner
    {
        return Partner::withoutGlobalScopes()->where('company_id', $this->cid())->where('name', $name)->whereNull('deleted_at')->first();
    }

    // -------------------------------------------------------------- products

    protected function products(): string
    {
        if (! $this->installed('inventories')) {
            return 'skipped: Inventory is not installed.';
        }

        app(CompanyWarehouseProvisioner::class)->provision($this->company);

        $root = app(CompanyCategoryProvisioner::class)->provision($this->company);
        $units = UOM::query()->where('name', 'Units')->firstOrFail();
        $created = 0;

        foreach ($this->profile()->products() as $row) {
            [$name, $category, $price, $cost, $stock, $isService] = $row;
            $barcode = $row[6] ?? null;
            $bySerial = ($row[7] ?? null) === 'serial';

            if ($this->product($name)) {
                continue;
            }

            // "Phones / Smartphones": each part a sub-category of the one
            // before, under the company's root.
            $categoryId = $root?->id;

            foreach (array_map('trim', explode('/', $category)) as $part) {
                $categoryId = $this->category($part, $categoryId);
            }
            $unitName = $this->profile()->extras()['product_units'][$name] ?? 'Units';
            $unit = $unitName === 'Units' ? $units : UOM::query()->where('name', $unitName)->firstOrFail();

            $product = Product::query()->create([
                'type'            => $isService ? ProductType::SERVICE : ProductType::GOODS,
                'name'            => $name,
                'price'           => $price,
                'cost'            => $cost,
                'is_storable'     => ! $isService,
                'enable_sales'    => true,
                'enable_purchase' => true,
                'uom_id'          => $unit->id,
                'uom_po_id'       => $unit->id,
                'category_id'     => $categoryId,
                'company_id'      => $this->cid(),
                // Only what the row names, so a profile without them (water)
                // makes exactly the products it made before profiles.
                ...($barcode ? ['barcode' => $barcode] : []),
                ...($bySerial ? ['tracking' => ProductTracking::SERIAL] : []),
            ]);

            if (in_array($name, $this->profile()->extras()['invoice_on_order'] ?? [], true)) {
                $product->forceFill(['invoice_policy' => 'order'])->save();
            }

            if ($bySerial && $stock > 0) {
                $this->serialStock($product, (int) $stock);
            } elseif (! $isService && $stock > 0) {
                app(ProductStock::class)->setOnHand($product, $stock);
            }

            $created++;
        }

        return $created === 0 ? 'skipped: products already there.' : "{$created} product(s) created with opening stock.";
    }

    /**
     * Opening stock of a serial-tracked product: one serial number per unit,
     * each on its own stock row, booked as an adjustment by the row's hooks
     * like setOnHand() (which keeps one row per product and cannot hold
     * serials).
     */
    protected function serialStock(Product $product, int $units): void
    {
        $warehouse = Warehouse::withoutGlobalScopes()->where('company_id', $this->cid())->orderBy('id')->first();

        if (! $warehouse?->lot_stock_location_id) {
            return;
        }

        for ($unit = 1; $unit <= $units; $unit++) {
            $lot = Lot::query()->create([
                'name'       => sprintf('SN%s%04d', substr((string) $product->barcode, -6) ?: $product->id, $unit),
                'product_id' => $product->id,
                'uom_id'     => $product->uom_id,
                'company_id' => $this->cid(),
            ]);

            ProductQuantity::query()->create([
                'product_id'              => $product->id,
                'company_id'              => $this->cid(),
                'location_id'             => $warehouse->lot_stock_location_id,
                'lot_id'                  => $lot->id,
                'quantity'                => 1,
                'inventory_diff_quantity' => 1,
            ]);
        }
    }

    public function product(string $name): ?Product
    {
        return Product::withoutGlobalScopes()
            ->where('company_id', $this->cid())->where('name', $name)->whereNull('deleted_at')->first();
    }

    protected function category(string $name, ?int $parentId): ?int
    {
        $category = Category::withoutGlobalScopes()
            ->where('company_id', $this->cid())->where('name', $name)->first();

        return ($category ?? Category::query()->create([
            'name'       => $name,
            'parent_id'  => $parentId,
            'company_id' => $this->cid(),
        ]))->id;
    }

    // ----------------------------------------------------------------- sales

    protected function pricelists(): string
    {
        return app(DemoPriceLists::class)->run($this);
    }

    protected function imports(): string
    {
        return app(DemoImports::class)->run($this);
    }

    protected function retail(): string
    {
        return app(DemoRetail::class)->run($this);
    }

    protected function stock(): string
    {
        return app(DemoStock::class)->run($this);
    }

    protected function messages(): string
    {
        return app(DemoMessages::class)->run($this);
    }

    protected function sales(): string
    {
        return app(DemoSales::class)->run($this);
    }

    protected function purchases(): string
    {
        return app(DemoPurchases::class)->run($this);
    }

    protected function factory(): string
    {
        return app(DemoFactory::class)->run($this);
    }

    protected function fleet(): string
    {
        return app(DemoFleet::class)->run($this);
    }

    protected function logistics(): string
    {
        return app(DemoLogistics::class)->run($this);
    }

    protected function hr(): string
    {
        return app(DemoPeople::class)->run($this);
    }

    protected function procedures(): string
    {
        return app(DemoProcedures::class)->run($this);
    }

    protected function bank(): string
    {
        return app(DemoBank::class)->run($this);
    }

    protected function recurring(): string
    {
        return app(DemoRecurring::class)->run($this);
    }

    /**
     * Who approves a demo booking. Fleet refuses a self-approval while the
     * company has another approver (protected decision, VehicleBookingService::mayDecide),
     * so once a company gains a second approver the demo user may no longer
     * approve its own requests: the other approver does it instead.
     */
    public function approverFor(VehicleBooking $booking): User
    {
        $user = $this->user();

        return app(VehicleBookingService::class)->approversFor($booking)
            ->first(fn (User $other): bool => (int) $other->getKey() !== (int) $user->getKey()) ?? $user;
    }

    protected function bookings(): string
    {
        return app(DemoBookings::class)->run($this);
    }

    protected function timeoff(): string
    {
        return app(DemoTimeOff::class)->run($this);
    }

    protected function letters(): string
    {
        return app(DemoLetters::class)->run($this);
    }

    protected function projects(): string
    {
        return app(DemoProjects::class)->run($this);
    }

    protected function taxes(): string
    {
        return app(DemoTaxes::class)->run($this);
    }

    protected function projectbilling(): string
    {
        return app(DemoProjectBilling::class)->run($this);
    }

    protected function followups(): string
    {
        return app(DemoInvoiceFollowUps::class)->run($this);
    }

    public function profile(): DemoProfile
    {
        return $this->profile;
    }

    public function company(): Company
    {
        return $this->company;
    }

    public function user(): User
    {
        return $this->user;
    }

    public function creditNote(Move $invoice): Move
    {
        return app(CreditNoteFromInvoice::class)->issue($invoice, 'Damaged goods returned', CreditNoteFromInvoice::APPLY);
    }

    public function expenses(): ExpenseRecorder
    {
        return app(ExpenseRecorder::class);
    }
}
