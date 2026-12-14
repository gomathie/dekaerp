<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Inventory\Enums\OperationType as OperationTypeEnum;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource;
use Systems365\Inventory\Models\Operation;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * Late deliveries and receipts of the current company (phase A3).
 *
 * The same figures as Inventory's "Needs attention": Operation::late() (the
 * one rule, I3) per type, and each type only for someone who may open its
 * list (Resource::canViewAny()), as the signed-in user.
 */
class LateTransfers implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public static function available(): bool
    {
        return class_exists(Operation::class)
            && PluginEntitlement::enabledForCurrent('inventories')
            && (DeliveryResource::canViewAny() || ReceiptResource::canViewAny());
    }

    public function description(): Stringable|string
    {
        return 'Count this company\'s late deliveries (goods going out) and late receipts (goods coming in) today.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request): Stringable|string
    {
        if (! static::available()) {
            return 'This person may not see deliveries or receipts.';
        }

        $this->context->markCompanyData();

        $lines = [];

        foreach ([
            [OperationTypeEnum::OUTGOING, DeliveryResource::class, 'Late deliveries', 'late-deliveries'],
            [OperationTypeEnum::INCOMING, ReceiptResource::class, 'Late receipts', 'late-receipts'],
        ] as [$type, $resource, $label, $source]) {
            if (! $resource::canViewAny()) {
                continue;
            }

            $lateQuery = Operation::query()
                ->whereHas('operationType', fn (Builder $query) => $query->where('type', $type))
                ->late();

            $late = (clone $lateQuery)->count();

            $lines[] = $label.': '.$late;

            $this->context->addResourceSource(__('assistant::assistant.sources.'.$source), $resource, ['activeTableView' => 'late']);
            $this->context->addFigure(__('assistant::assistant.sources.'.$source), (string) $late, $resource, ['activeTableView' => 'late']);

            // Names to the person only (user, 2026-12-14): the rows reach the
            // panel through addTable(); the model gets the count above.
            if ($late > 0) {
                $this->context->addTable(
                    __('assistant::assistant.sources.'.$source),
                    [__('assistant::assistant.tables.reference'), __('assistant::assistant.tables.contact'), __('assistant::assistant.tables.scheduled')],
                    $lateQuery
                        ->with('partner:id,name')
                        ->orderBy('scheduled_at')
                        ->orderBy('id')
                        ->limit(ToolContext::MAX_TABLE_ROWS)
                        ->get()
                        ->map(fn (Operation $operation): array => [
                            (string) $operation->name,
                            (string) ($operation->partner?->name ?? ''),
                            (string) $operation->scheduled_at?->translatedFormat('j M Y'),
                        ])
                        ->all(),
                    $late,
                    $resource,
                    ['activeTableView' => 'late'],
                );
            }
        }

        $lines[] = 'As of: '.now()->toDateString();

        return implode("\n", $lines);
    }
}
