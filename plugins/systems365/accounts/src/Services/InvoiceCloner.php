<?php

namespace Systems365\Account\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Partner;
use Systems365\Account\Models\Product;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

/**
 * IZ-7 (invoice parity plan, Zoho's "Clone"): a new draft customer invoice with the
 * same customer and lines, dated today.
 *
 * Always in the source invoice's own company, never the session's: the
 * lines' accounts, taxes and products belong to that company. The rate is
 * not copied; the draft takes today's like any new invoice, and a rate
 * someone confirmed on the old invoice stays with the old invoice. The
 * number, payments, references and links to orders are not copied.
 *
 * Checked here, not only on the button: Gate::before skips policies and a
 * Livewire call can be forged.
 */
class InvoiceCloner
{
    public const LANG = 'accounts::filament/resources/invoice/actions/more';

    public static function mayClone(?object $user, Move $source): bool
    {
        $companyId = (int) $source->company_id;

        if ($source->move_type !== MoveType::OUT_INVOICE
            || ! $user instanceof User || ! $user->is_active || $user->trashed()
            || ! app(CompanyContext::class)->mayWriteTo($companyId)
            || ! PluginEntitlement::enabledForCompany('accounts', $companyId)) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        // Accounts' and Invoices' own create permissions; a global role is
        // true for every company id, so ask it for this company.
        foreach (['create_account_invoice', 'create_invoice_invoice'] as $permission) {
            try {
                if ($user->hasPermissionInCompany($permission, $companyId)) {
                    return true;
                }
            } catch (PermissionDoesNotExist) {
                continue;
            }
        }

        return false;
    }

    public function clone(Move $source): Move
    {
        if (! static::mayClone(Auth::user(), $source)) {
            throw ValidationException::withMessages(['move' => __(self::LANG.'.clone.refused')]);
        }

        // An archived contact is soft-deleted; a new invoice to them would
        // be refused on confirm anyway, so say it now.
        if (! Partner::withoutGlobalScopes()->whereKey($source->partner_id)->whereNull('deleted_at')->exists()) {
            throw ValidationException::withMessages(['partner_id' => __(self::LANG.'.clone.archived-customer')]);
        }

        return DB::transaction(function () use ($source): Move {
            $today = today()->toDateString();

            $copy = Move::create([
                'company_id'              => $source->company_id,
                'partner_id'              => $source->partner_id,
                'partner_shipping_id'     => $source->partner_shipping_id,
                'journal_id'              => $source->journal_id,
                'currency_id'             => $source->currency_id,
                'invoice_user_id'         => Auth::id(),
                'invoice_payment_term_id' => $source->invoice_payment_term_id,
                'fiscal_position_id'      => $source->fiscal_position_id,
                'invoice_incoterm_id'     => $source->invoice_incoterm_id,
                'move_type'               => MoveType::OUT_INVOICE,
                'state'                   => MoveState::DRAFT,
                'date'                    => $today,
                'invoice_date'            => $today,
                'narration'               => $source->narration,
            ]);

            // Read past the scopes by the source's own key: an ownership
            // scope would hide another salesperson's lines.
            $lines = MoveLine::withoutGlobalScopes()
                ->where('move_id', $source->getKey())
                ->whereIn('display_type', [DisplayType::PRODUCT, DisplayType::LINE_SECTION, DisplayType::LINE_NOTE])
                ->orderBy('sort')->orderBy('id')
                ->with(['taxes' => fn ($query) => $query->withoutGlobalScopes()])
                ->get();

            foreach ($lines as $line) {
                $productId = $line->product_id && Product::withoutGlobalScopes()
                    ->whereKey($line->product_id)->whereNull('deleted_at')
                    ->where('company_id', $source->company_id)->exists()
                    ? $line->product_id
                    : null;

                $copyLine = $copy->lines()->create([
                    // Set explicitly: MoveLine costs a line without a type
                    // through its default branch, on the journal's account.
                    'display_type' => $line->display_type,
                    'product_id'   => $productId,
                    'account_id'   => $line->account_id,
                    'uom_id'       => $line->uom_id,
                    'name'         => $line->name,
                    'quantity'     => $line->quantity,
                    'price_unit'   => $line->price_unit,
                    'discount'     => $line->discount,
                    'currency_id'  => $source->currency_id,
                ]);

                if ($line->display_type === DisplayType::PRODUCT) {
                    $copyLine->taxes()->sync($line->taxes
                        ->filter(fn ($tax): bool => $tax->company_id === null || (int) $tax->company_id === (int) $source->company_id)
                        ->modelKeys());
                }
            }

            $copy = AccountFacade::computeAccountMove($copy->refresh());

            $copy->addMessage(['type' => 'note', 'body' => e(__(self::LANG.'.clone.history', ['number' => (string) $source->name]))]);

            return $copy;
        });
    }
}
