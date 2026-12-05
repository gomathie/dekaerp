<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * One valued stock movement (I1, 2026-12-01): quantity and value signed, in
 * positive, out negative, in the company currency. A product's stock value in
 * a company is the sum of its layers; its average cost is value ÷ quantity.
 *
 * Never changed after creation (§6.2 "never reprice the past"): a correction
 * is a new layer. Only StockValuation writes layers, and it stamps the
 * move's company, not the acting user's.
 */
class ValuationLayer extends Model
{
    use BelongsToCompany;

    public const RECEIPT = 'receipt';

    public const DELIVERY = 'delivery';

    public const RETURN_IN = 'return_in';

    public const RETURN_OUT = 'return_out';

    public const ADJUSTMENT = 'adjustment';

    public const SCRAP = 'scrap';

    public const OPENING = 'opening';

    /**
     * A supplier bill that differs from its receipt: no quantity; `value`
     * corrects stock still on hand, `cost_of_goods_value` is the part already
     * sold (outside stock value). See StockValuation::recordPriceDifference().
     */
    public const PRICE_DIFFERENCE = 'price_difference';

    /**
     * Freight, duty or clearing added to stock cost (I2): no quantity; split
     * like a price difference between stock on hand (`value`) and goods
     * already sold (`cost_of_goods_value`). See StockValuation::recordLandedCost().
     */
    public const LANDED_COST = 'landed_cost';

    /**
     * FIFO (INV-D2): the stock on hand when a product starts FIFO costing, as
     * one batch at its average cost. No quantity or value of its own (they
     * are already in the earlier layers), so nothing is posted.
     */
    public const FIFO_START = 'fifo_start';

    /**
     * FIFO: goods sent with no batch left were booked at the last cost; when
     * the next batch arrives, the difference to its real cost moves from
     * stock value to Cost of Goods Sold (user decision 2026-12-02).
     */
    public const COST_CORRECTION = 'cost_correction';

    public const AVERAGE = 'average';

    public const FIFO = 'fifo';

    protected $table = 'inventories_valuation_layers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'quantity'  => 'float',
            'unit_cost' => 'float',
            'value'     => 'float',

            'cost_of_goods_value' => 'float',
            'remaining_quantity'  => 'float',
            'remaining_value'     => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $layer): void {
            // Only the link to its journal entry may be filled in afterwards,
            // and, for FIFO, what is left of a batch as goods go out: that is
            // running bookkeeping, while quantity, unit cost and value (the
            // ledger figures) never change. StockValuation alone writes it,
            // under the product row lock.
            if (array_diff(array_keys($layer->getDirty()), ['account_move_id', 'remaining_quantity', 'remaining_value', 'updated_at']) !== []) {
                throw new LogicException('Valuation layers are not changed after creation; record a new layer instead.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Valuation layers are not deleted; record a new layer instead.');
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function move(): BelongsTo
    {
        return $this->belongsTo(Move::class);
    }
}
