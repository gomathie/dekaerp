<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Models\PurchaseOrder;

/**
 * Purchase orders still waiting for goods (phase A3), by the "To receive"
 * tab's own rule (Order::scopeAwaitingGoods()), for someone who may open the
 * purchase order list, as the signed-in user.
 */
class PurchasesToReceive implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public static function available(): bool
    {
        return class_exists(PurchaseOrder::class)
            && PluginEntitlement::enabledForCurrent('purchases')
            && PurchaseOrderResource::canViewAny();
    }

    public function description(): Stringable|string
    {
        return 'Count this company\'s confirmed purchase orders whose goods have not all been received.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request): Stringable|string
    {
        if (! static::available()) {
            return 'This person may not see purchase orders.';
        }

        $this->context->markCompanyData();

        $awaiting = PurchaseOrder::query()->awaitingGoods();
        $count = (clone $awaiting)->count();

        $this->context->addResourceSource(__('assistant::assistant.sources.to-receive'), PurchaseOrderResource::class, ['activeTableView' => 'to-receive']);
        $this->context->addFigure(__('assistant::assistant.sources.to-receive'), (string) $count, PurchaseOrderResource::class, ['activeTableView' => 'to-receive']);

        // Supplier names to the person only (user, 2026-12-14); the model
        // gets the count.
        if ($count > 0) {
            $this->context->addTable(
                __('assistant::assistant.sources.to-receive'),
                [__('assistant::assistant.tables.number'), __('assistant::assistant.tables.supplier'), __('assistant::assistant.tables.ordered')],
                $awaiting
                    ->with('partner:id,name')
                    ->orderBy('ordered_at')
                    ->orderBy('id')
                    ->limit(ToolContext::MAX_TABLE_ROWS)
                    ->get()
                    ->map(fn (PurchaseOrder $order): array => [
                        (string) $order->name,
                        (string) ($order->partner?->name ?? ''),
                        (string) $order->ordered_at?->translatedFormat('j M Y'),
                    ])
                    ->all(),
                $count,
                PurchaseOrderResource::class,
                ['activeTableView' => 'to-receive'],
            );
        }

        return 'Purchase orders waiting for goods: '.$count."\nAs of: ".now()->toDateString();
    }
}
