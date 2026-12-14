<?php

namespace Systems365\Account\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\InvoiceShareLink;
use Systems365\Account\Models\Move;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * IZ-8 (invoice parity plan, Zoho's "Share Invoice Link"; IZ-D4 public only for now):
 * a link that opens one posted customer invoice and its PDF without signing
 * in, for customers reached on WhatsApp rather than email.
 *
 * Every rule is here, and nowhere else:
 * - Who may make or disable links is who may send that invoice a reminder
 *   (`InvoiceReminders::maySend()`: active member of the invoice's company
 *   with the invoice edit permission, and the module granted). Checked again
 *   here because Gate::before skips policies and a Livewire call can be
 *   forged.
 * - Only a posted customer invoice. A cancelled, reset or deleted invoice
 *   stops answering at once (404), whatever its links' expiry.
 * - A link expires: 90 days by default, never more than a year, never today
 *   or earlier. The token is 64 random characters, shown once, stored only as
 *   a SHA-256 hash, and compared only as a hash.
 * - Opening one is counted on its row (rate limiting is the route's
 *   `throttle:invoice-share-link`).
 */
class InvoiceShareLinks
{
    public const LANG = 'accounts::filament/resources/invoice/actions/share';

    public const DEFAULT_DAYS = 90;

    public const MAX_DAYS = 365;

    protected const TOKEN_LENGTH = 64;

    /**
     * The shape a token must have before anything is looked up: a guess of
     * another shape costs no query.
     */
    public const TOKEN_PATTERN = '[A-Za-z0-9]{64}';

    public static function mayShare(?object $user, Move $move): bool
    {
        return static::isShareable($move)
            && InvoiceReminders::maySend($user, (int) $move->company_id);
    }

    /**
     * Whether the invoice itself may be shown through a link, whoever asks.
     */
    public static function isShareable(Move $move): bool
    {
        return $move->move_type === MoveType::OUT_INVOICE
            && $move->state === MoveState::POSTED;
    }

    public static function defaultExpiry(): Carbon
    {
        return today()->addDays(self::DEFAULT_DAYS);
    }

    /**
     * Make a link and return its address. The address is returned here and
     * nowhere else: it is not stored, logged or recoverable.
     */
    public function issue(Move $move, CarbonInterface $expiresOn): string
    {
        $this->assertMayShare($move);

        $expiresOn = Carbon::parse($expiresOn)->startOfDay();

        // A link valid until today would be dead on arrival, and one beyond a
        // year is a credential nobody remembers handing out.
        if ($expiresOn->lte(today()) || $expiresOn->gt(today()->addDays(self::MAX_DAYS))) {
            throw ValidationException::withMessages(['expires_on' => __(self::LANG.'.expiry-out-of-range', ['days' => self::MAX_DAYS])]);
        }

        $token = Str::random(self::TOKEN_LENGTH);

        DB::transaction(function () use ($move, $token, $expiresOn): void {
            $link = new InvoiceShareLink;
            // company_id comes from the invoice (InheritsParentCompany), never
            // from the session.
            $link->forceFill([
                'move_id'       => $move->getKey(),
                'company_id'    => $move->company_id,
                'token_hash'    => static::hash($token),
                // Valid through the chosen day.
                'expires_at'    => $expiresOn->copy()->endOfDay(),
                'created_by_id' => Auth::id(),
            ])->save();

            $move->addMessage(['type' => 'note', 'body' => e(__(self::LANG.'.history.created', [
                'name' => (string) Auth::user()?->name,
                'date' => $expiresOn->translatedFormat('j M Y'),
            ]))]);
        });

        return route('accounts.invoice-share.show', ['token' => $token]);
    }

    /**
     * Disable every link of the invoice that still works.
     *
     * @return int how many were disabled
     */
    public function revokeAll(Move $move): int
    {
        $this->assertMayShare($move, allowAnyState: true);

        return DB::transaction(function () use ($move): int {
            $count = $this->liveLinks($move)->update([
                'revoked_at'    => now(),
                'revoked_by_id' => Auth::id(),
                'updated_at'    => now(),
            ]);

            if ($count > 0) {
                $move->addMessage(['type' => 'note', 'body' => e(__(self::LANG.'.history.revoked', [
                    'name'  => (string) Auth::user()?->name,
                    'count' => $count,
                ]))]);
            }

            return $count;
        });
    }

    public function liveCount(Move $move): int
    {
        return $this->liveLinks($move)->count();
    }

    /**
     * The link and its invoice for a token, or null for anything that must
     * not be shown: unknown, expired or disabled link, an invoice no longer
     * posted, or the module removed from the company. One answer for all of
     * them, so a caller learns nothing about which.
     *
     * Read past the scopes because a public request has no session company;
     * only the row matching the hash is reachable.
     *
     * @return array{0: InvoiceShareLink, 1: Move}|null
     */
    public function resolve(string $token): ?array
    {
        if (! preg_match('/\A'.self::TOKEN_PATTERN.'\z/', $token)) {
            return null;
        }

        $link = InvoiceShareLink::withoutGlobalScopes()
            ->where('token_hash', static::hash($token))
            ->first();

        if (! $link?->isUsable()) {
            return null;
        }

        $move = Move::withoutGlobalScopes()->whereKey($link->move_id)->first();

        if (! $move instanceof Move
            || (int) $move->company_id !== (int) $link->company_id
            || ! static::isShareable($move)
            || ! PluginEntitlement::enabledForCompany('accounts', (int) $move->company_id)) {
            return null;
        }

        return [$link, $move];
    }

    /**
     * Count an opening. A query update, not a model save: there is no user,
     * and the read-only guard must not turn a customer's visit into an error.
     */
    public function recordOpen(InvoiceShareLink $link): void
    {
        InvoiceShareLink::withoutGlobalScopes()
            ->whereKey($link->getKey())
            ->update([
                'opened_count'   => DB::raw('opened_count + 1'),
                'last_opened_at' => now(),
            ]);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    protected function liveLinks(Move $move)
    {
        return InvoiceShareLink::withoutGlobalScopes()
            ->where('move_id', $move->getKey())
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    /**
     * Disabling links stays possible after the invoice was cancelled or reset:
     * that is exactly when someone wants old links gone.
     */
    protected function assertMayShare(Move $move, bool $allowAnyState = false): void
    {
        $allowed = $allowAnyState
            ? $move->move_type === MoveType::OUT_INVOICE && InvoiceReminders::maySend(Auth::user(), (int) $move->company_id)
            : static::mayShare(Auth::user(), $move);

        if (! $allowed) {
            throw ValidationException::withMessages(['move' => __(self::LANG.'.refused')]);
        }
    }
}
