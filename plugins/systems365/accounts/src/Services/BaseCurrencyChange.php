<?php

namespace Systems365\Account\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SecurityAuditLogger;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

/**
 * Changing a company's base currency after it has accounting entries
 * (D-CR-4, user decision 2026-11-13): allowed, but only for an active Super
 * Admin, only with a reason, and always audited with the old and new
 * currency. Posted entries keep their own currency and rate.
 *
 * Every other path is still refused by CompanyObserver. The observer lets a
 * save through only while this service holds that company, so the API,
 * imports and the plain company form cannot use the exception.
 */
class BaseCurrencyChange
{
    public const AUDIT_ACTION = 'company.base-currency-changed';

    protected static ?int $authorizedCompanyId = null;

    public static function authorizes(Company $company): bool
    {
        return static::$authorizedCompanyId !== null
            && static::$authorizedCompanyId === (int) $company->getKey();
    }

    /**
     * Posted entries the warning names. Read past the global scopes: the
     * Super Admin may be working in another company, and a scoped count would
     * then say zero and make the warning look harmless.
     */
    public function postedEntryCount(Company $company): int
    {
        return Move::withoutGlobalScopes()
            ->where('company_id', $company->getKey())
            ->where('state', MoveState::POSTED)
            ->count();
    }

    public static function mayChange(?User $user): bool
    {
        return $user instanceof User && $user->is_active && $user->isSuperAdmin();
    }

    /**
     * @throws AuthorizationException when the actor is not an active Super Admin
     * @throws ValidationException when the reason or currency is unusable
     */
    public function change(Company $company, int $currencyId, string $reason, bool $moveEmptyJournals = true): void
    {
        // The web guard by name: Sanctum's guard can be the default, and an
        // API token must never reach this exception.
        $actor = Auth::guard('web')->user();

        if (! static::mayChange($actor)) {
            throw new AuthorizationException(__('accounts::services/base-currency-change.not-allowed'));
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => __('accounts::services/base-currency-change.reason-required'),
            ]);
        }

        $currency = Currency::query()->whereKey($currencyId)->where('active', true)->first();

        if (! $currency instanceof Currency) {
            throw ValidationException::withMessages([
                'currency_id' => __('accounts::services/base-currency-change.currency-invalid'),
            ]);
        }

        $oldCurrencyId = (int) $company->currency_id;

        if ($oldCurrencyId === (int) $currency->getKey()) {
            throw ValidationException::withMessages([
                'currency_id' => __('accounts::services/base-currency-change.same-currency'),
            ]);
        }

        $postedEntries = $this->postedEntryCount($company);

        static::$authorizedCompanyId = (int) $company->getKey();

        try {
            $company->currency_id = $currency->getKey();
            $company->save();
        } finally {
            static::$authorizedCompanyId = null;
        }

        $movedJournals = $moveEmptyJournals ? $this->moveEmptyJournals($company, $oldCurrencyId, (int) $currency->getKey()) : [];

        app(SecurityAuditLogger::class)->record(
            static::AUDIT_ACTION,
            $company,
            $actor,
            (int) $company->getKey(),
            ['currency_id' => $oldCurrencyId],
            [
                'currency_id'    => (int) $currency->getKey(),
                'reason'         => $reason,
                'posted_entries' => $postedEntries,
                'moved_journals' => $movedJournals,
            ],
        );
    }

    /**
     * Cash and bank journals still in the old currency, with no journal item
     * yet, follow the company into the new one. MERU (#8) kept its ZMW
     * journals after moving to KES, and bank reconciliation refused every
     * statement (DEKAERP-35). A journal with items keeps its currency: its
     * posted lines were booked in it. Read past the scopes by the company's
     * key, because the Super Admin may be working in another company.
     *
     * @return list<int> the journals moved
     */
    public function moveEmptyJournals(Company $company, int $fromCurrencyId, int $toCurrencyId): array
    {
        $ids = Journal::withoutGlobalScopes()
            ->where('company_id', $company->getKey())
            ->whereIn('type', [JournalType::BANK, JournalType::CASH])
            ->where('currency_id', $fromCurrencyId)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('accounts_account_move_lines')
                ->whereColumn('accounts_account_move_lines.journal_id', 'accounts_journals.id'))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($ids !== []) {
            Journal::withoutGlobalScopes()->whereKey($ids)->update(['currency_id' => $toCurrencyId]);
        }

        return $ids;
    }
}
