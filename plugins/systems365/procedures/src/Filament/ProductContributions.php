<?php

namespace Systems365\Procedure\Filament;

use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Illuminate\Support\Facades\Route;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Product\Filament\Resources\ProductResource\Support\ProductSchemaRegistry;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;

/**
 * "How to set this up" on a product's page (plan 14 Task 10, D-SOP-6).
 * Contributed through ProductSchemaRegistry, so Products never names this
 * optional module.
 */
class ProductContributions
{
    protected const MAX = 20;

    protected static bool $registered = false;

    /**
     * Once per process: packageBooted() runs again after an install and the
     * registry is static, so a second call would show the section twice.
     */
    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        ProductSchemaRegistry::infolist('left.append', fn (): Component => Section::make(__('procedures::google-docs.product-title'))
            ->icon('heroicon-o-book-open')
            ->visible(fn (?Product $record): bool => static::proceduresFor($record, auth()->user()) !== [])
            ->schema([
                View::make('procedures::filament.product-procedures'),
            ]));
    }

    /**
     * Published procedures whose published version names the product (or,
     * for a variant, its product), in the product's company; a shared
     * product shows the current company's. The link is read from the version
     * and not from the draft's products: an editor's unfinished change is
     * not for readers yet (D-SOP-4).
     *
     * @return list<array{title: string, url: string}>
     */
    public static function proceduresFor(?Product $product, ?User $user): array
    {
        $companyId = $product?->company_id ? (int) $product->company_id : ProceduresAccess::currentCompanyId();

        if (! $product?->exists
            || ! ProceduresAccess::mayRead($user, $companyId)
            // A route that was not cached must not stop the product's page.
            || ! Route::has(ReadProcedure::getRouteName())) {
            return [];
        }

        $productIds = array_values(array_filter([(int) $product->getKey(), (int) $product->parent_id]));

        return Version::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('procedure_id', Procedure::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('state', ProcedureState::PUBLISHED->value)
                ->select('id'))
            ->whereRaw('number = (select max(newest.number) from procedures_versions as newest where newest.procedure_id = procedures_versions.procedure_id)')
            ->where(function ($query) use ($productIds): void {
                foreach ($productIds as $productId) {
                    $query->orWhereJsonContains('snapshot->product_ids', $productId);
                }
            })
            ->orderBy('snapshot->title')
            ->limit(self::MAX)
            ->get(['id', 'procedure_id', 'snapshot'])
            ->map(fn (Version $version): array => [
                'title' => (string) ($version->snapshot['title'] ?? ''),
                'url'   => ReadProcedure::getUrl(['procedure' => $version->procedure_id]),
            ])
            ->all();
    }
}
