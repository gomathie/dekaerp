<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\PickBatchState;
use Systems365\Inventory\Services\PickBatches;
use Systems365\Support\Exceptions\CrossCompanyException;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

class PickBatchOperation extends Pivot
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = PickBatch::class;

    protected static string $parentCompanyKey = 'pick_batch_id';

    protected $table = 'inventories_pick_batch_operations';

    public $incrementing = true;

    protected $fillable = [
        'pick_batch_id',
        'operation_id',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PickBatch::class, 'pick_batch_id');
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (PickBatchOperation $row): void {
            $batch = PickBatch::withoutGlobalScopes()->find($row->pick_batch_id);

            // Same reason as a material-request line: the delivery id is
            // fillable so the form can attach it, and a crafted id must not
            // land on another company's batch.
            if (! $batch || ! app(CompanyContext::class)->mayWriteTo($batch->company_id)) {
                throw CrossCompanyException::forCompany((int) ($batch->company_id ?? 0));
            }

            if ($batch->state !== PickBatchState::DRAFT) {
                throw ValidationException::withMessages([
                    'operations' => __('inventories::pick-batches.errors.membership-locked'),
                ]);
            }

            // Holds the delivery for this open batch. Cleared when the batch
            // is done or cancelled, which is what lets the delivery join a
            // later round. Unique, so a second open batch cannot take it.
            $row->open_operation_id = $row->operation_id;

            app(PickBatches::class)->assertDelivery($batch, (int) $row->operation_id, (int) $row->getKey());
        });
    }
}
