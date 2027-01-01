<?php

namespace Systems365\Accounting\Filament\Clusters\Accounting\Resources;

use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Facades\Tax as TaxFacade;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Tax;
use Systems365\Account\Settings\DefaultAccountSettings;
use Systems365\Accounting\Filament\Clusters\Accounting;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Pages\CreateJournalEntry;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Pages\EditJournalEntry;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Pages\ListJournalEntries;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Pages\ViewJournalEntry;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Schemas\JournalEntryForm;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Schemas\JournalEntryInfolist;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Tables\JournalEntriesTable;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\PaymentResource\Pages\ViewPayment as CustomerViewPayment;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages\ViewPayment as VendorViewPayment;
use Systems365\Accounting\Models\JournalEntry;
use Systems365\Field\Filament\Traits\HasCustomFields;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Filament\Forms\Components\Repeater;
use Systems365\Support\Filament\Forms\Components\Repeater\TableColumn;
use Systems365\Support\Filament\Summarizers\Sum;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

class JournalEntryResource extends Resource
{
    use HasCustomFields;

    protected static ?string $model = JournalEntry::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static ?string $cluster = Accounting::class;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    public static function getModelLabel(): string
    {
        return __('accounting::filament/clusters/accounting/resources/journal-entry.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/accounting/resources/journal-entry.navigation.title');
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            __('accounting::filament/clusters/accounting/resources/journal-entry.global-search.partner')  => $record?->partner?->name ?? '—',
            __('accounting::filament/clusters/accounting/resources/journal-entry.global-search.date')     => $record?->invoice_date ?? '—',
            __('accounting::filament/clusters/accounting/resources/journal-entry.global-search.due-date') => $record?->invoice_date_due ?? '—',
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return JournalEntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JournalEntriesTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return JournalEntryInfolist::configure($schema);
    }

    public static function getLineRepeater(): Repeater
    {
        return Repeater::make('lines')
            ->relationship('lines')
            ->hiddenLabel()
            ->compact()
            ->live()
            ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.title'))
            ->addActionLabel(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.add-item'))
            ->collapsible()
            ->defaultItems(0)
            ->deleteAction(function (Action $action) {
                $action->requiresConfirmation();
            })
            ->addable(fn ($record): bool => ! in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL]))
            ->deletable(fn ($record): bool => ! in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL]))
            ->reorderable(false)
            ->table([
                TableColumn::make('account_id')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.account'))
                    ->resizable()
                    ->wrapHeader()
                    ->markAsRequired(),
                TableColumn::make('partner_id')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.partner'))
                    ->resizable()
                    ->toggleable(),
                TableColumn::make('name')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.label'))
                    ->resizable()
                    ->toggleable(),
                TableColumn::make('amount_currency')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.amount-currency'))
                    ->resizable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TableColumn::make('currency_id')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.currency'))
                    ->resizable()
                    ->markAsRequired()
                    ->toggleable(isToggledHiddenByDefault: true),
                TableColumn::make('taxes')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.taxes'))
                    ->resizable()
                    ->toggleable(),
                TableColumn::make('debit')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.debit'))
                    ->resizable()
                    ->summarize(Sum::make())
                    ->markAsRequired(),
                TableColumn::make('credit')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.credit'))
                    ->resizable()
                    ->summarize(Sum::make())
                    ->markAsRequired(),
                TableColumn::make('discount_amount_currency')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.columns.discount-amount-currency'))
                    ->resizable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->schema([
                Hidden::make('display_type'),
                Select::make('account_id')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.account'))
                    ->relationship(
                        'account',
                        'name',
                        modifyQueryUsing: fn (Builder $query, Get $get) => $query->where(owned_by_company($get('../../company_id'))),
                    )
                    // UF-053d (upstream #1721): accountants pick by code, and names
                    // such as Bank / Bank Fees / Bank Suspense look alike. Same label
                    // and search as invoice lines (HasLinesWithoutProduct).
                    ->getOptionLabelFromRecordUsing(fn ($record): string => trim($record->code.' '.$record->name))
                    ->searchable(['code', 'name'])
                    ->required()
                    ->preload()
                    ->live()
                    ->wrapOptionLabels(false)
                    ->selectablePlaceholder(false)
                    ->dehydrated()
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL])),
                Select::make('partner_id')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.partner'))
                    ->relationship('partner', 'name')
                    ->searchable()
                    ->wrapOptionLabels(false)
                    ->preload()
                    ->selectablePlaceholder(false)
                    ->dehydrated()
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL])),
                TextInput::make('name')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.label'))
                    ->dehydrated()
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL])),
                TextInput::make('amount_currency')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.amount-currency'))
                    ->numeric()
                    ->default(0)
                    ->maxValue(99999999999)
                    ->live(onBlur: true)
                    ->dehydrated()
                    ->afterStateUpdated(fn (Set $set, Get $get) => self::amountCurrencyUpdated($set, $get))
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL])),
                Select::make('currency_id')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.currency'))
                    ->relationship(
                        name: 'currency',
                        titleAttribute: 'name',
                        // CR-6: only the company's permitted currencies, when it has a list.
                        modifyQueryUsing: fn (Builder $query) => $query->active()->permittedFor(current_company_id()),
                    )
                    ->default(current_company()?->currency_id)
                    ->required()
                    ->live()
                    ->selectablePlaceholder(false)
                    ->dehydrated()
                    ->wrapOptionLabels(false)
                    ->afterStateUpdated(fn (Set $set, Get $get) => self::currencyUpdated($set, $get))
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL])),
                Select::make('taxes')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.taxes'))
                    ->relationship(
                        'taxes',
                        'name',
                        modifyQueryUsing: fn (Builder $query, Get $get) => $query->where(owned_by_company($get('../../company_id'))),
                    )
                    ->getOptionLabelFromRecordUsing(function ($record): string {
                        return $record->name.' ('.$record->type_tax_use->getLabel().')';
                    })
                    ->searchable()
                    ->multiple()
                    ->preload()
                    ->dehydrated()
                    ->live()
                    ->wrapOptionLabels(false)
                    ->afterStateUpdated(fn (Get $get, Set $set) => self::taxesUpdated($set, $get))
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL])),
                TextInput::make('debit')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.debit'))
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(99999999999)
                    ->live(onBlur: true)
                    ->dehydrated()
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL]))
                    ->afterStateUpdated(fn (Set $set, Get $get) => self::debitUpdated($set, $get)),
                TextInput::make('credit')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.credit'))
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(99999999999)
                    ->live(onBlur: true)
                    ->dehydrated()
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL]))
                    ->afterStateUpdated(fn (Set $set, Get $get) => self::creditUpdated($set, $get)),
                TextInput::make('discount_amount_currency')
                    ->label(__('accounting::filament/clusters/accounting/resources/journal-entry.form.tabs.lines.repeater.fields.discount-amount-currency'))
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(99999999999)
                    ->live(onBlur: true)
                    ->dehydrated()
                    ->disabled(fn ($record) => in_array($record?->parent_state, [MoveState::POSTED, MoveState::CANCEL]))
                    ->afterStateUpdated(fn (Set $set, Get $get) => self::discountAmountCurrencyUpdated($set, $get)),
            ]);
    }

    private static function currencyUpdated(Set $set, Get $get): void {}

    private static function taxesUpdated(Set $set, Get $get): void
    {
        self::recalculateJournalTaxLines($get, $set);
    }

    private static function amountCurrencyUpdated(Set $set, Get $get): void
    {
        if ($get('amount_currency') >= 0) {
            $set('debit', $get('amount_currency'));
            $set('credit', 0);
        } else {
            $set('debit', 0);
            $set('credit', abs($get('amount_currency')));
        }

        self::recalculateJournalTaxLines($get, $set);
    }

    private static function debitUpdated(Set $set, Get $get): void
    {
        $set('credit', 0);

        $set('amount_currency', $get('debit'));

        self::recalculateJournalTaxLines($get, $set);
    }

    private static function creditUpdated(Set $set, Get $get): void
    {
        $set('debit', 0);

        $set('amount_currency', -1 * $get('credit'));

        self::recalculateJournalTaxLines($get, $set);
    }

    private static function discountAmountCurrencyUpdated(Set $set, Get $get): void {}

    private static function recalculateJournalTaxLines(Get $get, Set $set): void
    {
        $lines = $get('../../lines') ?? [];

        if (empty($lines)) {
            return;
        }

        $currencyId = $get('currency_id');
        $companyId = $get('../../company_id');
        $journalId = $get('../../journal_id');

        if (! $currencyId || ! $companyId) {
            return;
        }

        $currency = Currency::find($currencyId);
        $company = Company::find($companyId);

        if (! $currency || ! $company) {
            return;
        }

        $journal = $journalId ? Journal::find($journalId) : null;
        $suspenseAccountId = $journal?->suspense_account_id ?? (new DefaultAccountSettings)->account_journal_suspense_account_id;

        $lines = collect($lines)
            ->reject(function ($line) {
                $name = $line['name'] ?? '';

                return str_starts_with($name, 'Tax:') || $name === 'Automatic Balancing';
            })
            ->values()
            ->all();

        if (empty($lines)) {
            $set('../../lines', []);

            return;
        }

        $mockMove = new AccountMove([
            'currency_id' => $currency->id,
            'company_id'  => $company->id,
            'journal_id'  => $journalId,
        ]);

        $mockMove->setRelation('currency', $currency);
        $mockMove->setRelation('company', $company);

        $totalDebit = collect($lines)->sum(fn ($lineData) => (float) ($lineData['debit'] ?? 0));
        $totalCredit = collect($lines)->sum(fn ($lineData) => (float) ($lineData['credit'] ?? 0));

        $baseLines = [];

        foreach ($lines as $lineData) {
            if (empty($lineData['taxes'])) {
                continue;
            }

            $mockLine = self::createMockMoveLine($lineData, $mockMove, $currency, $company);

            $baseLine = AccountFacade::productBaseLine($mockLine);

            $baseLine = TaxFacade::withTaxDetails($baseLine, $company);

            $baseLine = TaxFacade::withAccountingData($baseLine, $company);

            $baseLines[] = $baseLine;
        }

        $taxLinesMap = [];

        foreach ($baseLines as $baseLine) {
            $taxesData = $baseLine['tax_details']['taxes_data'] ?? [];

            foreach ($taxesData as $taxData) {
                if (! isset($taxData['tax_reps_data']) || empty($taxData['tax_reps_data'])) {
                    continue;
                }

                foreach ($taxData['tax_reps_data'] as $taxRepData) {
                    $accountId = $taxRepData['account']?->id ?? null;

                    if (! $accountId) {
                        continue;
                    }

                    $partnerId = $baseLine['partner']->id ?? null;

                    $key = $accountId.'_'.($partnerId ?? 'null');

                    if (! isset($taxLinesMap[$key])) {
                        $taxName = $taxData['tax']->name ?? 'Tax';

                        $taxLinesMap[$key] = [
                            'display_type'             => 'tax',
                            'account_id'               => $accountId,
                            'partner_id'               => $partnerId,
                            'name'                     => 'Tax: '.$taxName,
                            'amount_currency'          => 0,
                            'currency_id'              => $currency->id,
                            'taxes'                    => [],
                            'debit'                    => 0,
                            'credit'                   => 0,
                            'discount_amount_currency' => 0,
                        ];
                    }

                    $taxAmount = $taxRepData['tax_amount'] ?? $taxRepData['tax_amount_currency'] ?? 0;

                    $taxLinesMap[$key]['amount_currency'] += $taxAmount;

                    if ($taxAmount < 0) {
                        $taxLinesMap[$key]['credit'] += abs($taxAmount);
                    } else {
                        $taxLinesMap[$key]['debit'] += abs($taxAmount);
                    }
                }
            }
        }

        $lines = array_values($lines);

        foreach ($taxLinesMap as $key => $taxLine) {
            $taxLine['debit'] = round($taxLine['debit'], 2);
            $taxLine['credit'] = round($taxLine['credit'], 2);
            $taxLine['amount_currency'] = round($taxLine['amount_currency'], 2);

            $taxLinesMap[$key] = $taxLine;

            $lines[] = $taxLine;

            $totalDebit += $taxLine['debit'];
            $totalCredit += $taxLine['credit'];
        }

        $balancingLine = self::calculateBalancingLine($totalDebit, $totalCredit, $company, $suspenseAccountId);

        if ($balancingLine) {
            $lines[] = $balancingLine;
        }

        $set('../../lines', $lines);
    }

    private static function createMockMoveLine(array $lineData, AccountMove $mockMove, Currency $currency, Company $company): MoveLine
    {
        $partner = isset($lineData['partner_id']) ? Partner::find($lineData['partner_id']) : null;
        $account = isset($lineData['account_id']) ? Account::find($lineData['account_id']) : null;

        $amountCurrency = ($lineData['debit'] ?? 0) - ($lineData['credit'] ?? 0);

        $mockLine = new MoveLine([
            'amount_currency' => $amountCurrency,
            'balance'         => $amountCurrency,
            'name'            => $lineData['name'] ?? '',
        ]);

        $taxIds = $lineData['taxes'] ?? [];
        $mockLine->setRelation('taxes', Tax::whereIn('id', $taxIds)->get());
        $mockLine->setRelation('currency', $currency);
        $mockLine->setRelation('company', $company);
        $mockLine->setRelation('move', $mockMove);

        if ($partner) {
            $mockLine->setRelation('partner', $partner);
        }

        if ($account) {
            $mockLine->setRelation('account', $account);
        }

        return $mockLine;
    }

    private static function recalculateBalancingLineOnly(Get $get, Set $set): void
    {
        $lines = $get('../../lines') ?? [];

        if (empty($lines)) {
            return;
        }

        $companyId = $get('../../company_id');
        $journalId = $get('../../journal_id');

        if (! $companyId) {
            return;
        }

        $company = Company::find($companyId);

        if (! $company) {
            return;
        }

        $journal = $journalId ? Journal::find($journalId) : null;

        $suspenseAccountId = $journal?->suspense_account_id ?? (new DefaultAccountSettings)->account_journal_suspense_account_id;

        $linesWithoutBalancing = collect($lines)
            ->reject(fn ($line) => ($line['is_auto_generated'] ?? false) && ($line['auto_type'] ?? null) === 'balancing')
            ->values()
            ->all();

        $totalDebit = collect($linesWithoutBalancing)->sum(fn ($lineData) => data_get($lineData, 'debit', 0));
        $totalCredit = collect($linesWithoutBalancing)->sum(fn ($lineData) => data_get($lineData, 'credit', 0));

        $balancingLine = self::calculateBalancingLine($totalDebit, $totalCredit, $company, $suspenseAccountId);

        if ($balancingLine) {
            $linesWithoutBalancing[] = $balancingLine;
        }

        $set('../../lines', $linesWithoutBalancing);
    }

    private static function calculateBalancingLine(float $totalDebit, float $totalCredit, Company $company, ?int $accountId = null): ?array
    {
        $difference = round($totalDebit - $totalCredit, 2);

        if (abs($difference) < 0.01) {
            return null;
        }

        if (! $accountId) {
            return null;
        }

        return [
            'account_id'               => $accountId,
            'partner_id'               => null,
            'name'                     => 'Automatic Balancing',
            'amount_currency'          => -$difference,
            'currency_id'              => $company->currency_id,
            'taxes'                    => [],
            'debit'                    => $difference < 0 ? abs($difference) : 0,
            'credit'                   => $difference > 0 ? $difference : 0,
            'discount_amount_currency' => 0,
            'is_auto_generated'        => true,
            'auto_type'                => 'balancing',
        ];
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        $navigationItems = $page->generateNavigationItems([
            ViewJournalEntry::class,
            EditJournalEntry::class,
        ]);

        if ($payment = $page->getRecord()?->originPayment) {
            $navigationItems[] = NavigationItem::make(__('accounting::filament/clusters/accounting/resources/journal-entry.record-sub-navigation.payment'))
                ->icon('heroicon-o-banknotes')
                ->url(function () use ($payment) {
                    if ($payment->partner_type === 'customer') {
                        return CustomerViewPayment::getUrl(['record' => $payment->id]);
                    } else {
                        return VendorViewPayment::getUrl(['record' => $payment->id]);
                    }
                });
        }

        return $navigationItems;
    }

    public static function getPages(): array
    {
        return [
            'index'    => ListJournalEntries::route('/'),
            'create'   => CreateJournalEntry::route('/create'),
            'view'     => ViewJournalEntry::route('/{record}'),
            'edit'     => EditJournalEntry::route('/{record}/edit'),
        ];
    }
}
