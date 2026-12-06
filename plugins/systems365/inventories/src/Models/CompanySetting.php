<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Per-company inventory switches, one row per company (I1, 2026-12-01).
 * Read through forCompany(), never through the scoped model: a stock move is
 * valued for its own company whoever completes it.
 */
class CompanySetting extends Model
{
    use BelongsToCompany;

    public const PERIODIC = 'periodic';

    public const PERPETUAL = 'perpetual';

    protected $table = 'inventories_company_settings';

    /**
     * Mirrors the column defaults, so an unsaved row from forCompany() reads
     * the same as a saved one.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stock_valuation' => self::PERIODIC,
        'count_days_a'    => 30,
        'count_days_b'    => 90,
        'count_days_c'    => 365,
    ];

    /**
     * Only the company. The switch and its accounts are set through
     * StockValuation::switchToPerpetual(), which checks them first.
     */
    protected $fillable = [
        'company_id',
    ];

    protected function casts(): array
    {
        return [
            'perpetual_since'            => 'immutable_datetime',
            'stock_valuation_account_id' => 'integer',
            'stock_input_account_id'     => 'integer',
            'cost_of_goods_account_id'   => 'integer',
            'valuation_journal_id'       => 'integer',
            'count_days_a'               => 'integer',
            'count_days_b'               => 'integer',
            'count_days_c'               => 'integer',
            'abc_classified_at'          => 'immutable_datetime',
        ];
    }

    public static function forCompany(int $companyId): self
    {
        return static::withoutGlobalScopes()->where('company_id', $companyId)->first()
            ?? new static(['company_id' => $companyId]);
    }

    public function isPerpetual(): bool
    {
        return $this->stock_valuation === self::PERPETUAL && $this->perpetual_since !== null;
    }
}
