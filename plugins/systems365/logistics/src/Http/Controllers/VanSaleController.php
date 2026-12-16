<?php

namespace Systems365\Logistics\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Systems365\Logistics\Services\VanSaleService;

/**
 * Public van-sale link. The token is the credential. Customer and product
 * ids are re-checked against the link's company in VanSaleService.
 */
class VanSaleController extends Controller
{
    public function show(string $token, VanSaleService $sales): Response
    {
        $link = $sales->resolve($token);
        $trip = $link->trip()->withoutGlobalScopes()->first();
        $companyId = (int) $link->company_id;

        return $this->secureView('logistics::van-sale.show', [
            'token'     => $token,
            'trip'      => $trip,
            'customers' => \Systems365\Partner\Models\Partner::withoutGlobalScopes()
                ->where(function ($query) use ($companyId): void {
                    $query->where('company_id', $companyId)->orWhereNull('company_id');
                })
                ->orderBy('name')
                ->limit(200)
                ->pluck('name', 'id'),
            'products'  => \Systems365\Product\Models\Product::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->orderBy('name')
                ->limit(200)
                ->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request, string $token, VanSaleService $sales): Response
    {
        $validated = $request->validate([
            'customer_id'     => ['required', 'integer'],
            'product_id'      => ['required', 'integer'],
            'quantity'        => ['required', 'numeric', 'min:0.0001'],
            'client_id'       => ['required', 'string', 'max:64'],
            'momo_reference'  => ['nullable', 'string', 'max:100'],
        ]);

        $link = $sales->resolve($token);
        $sales->sell(
            $link,
            (int) $validated['customer_id'],
            [['product_id' => (int) $validated['product_id'], 'quantity' => (float) $validated['quantity']]],
            $validated['client_id'],
            $validated['momo_reference'] ?? null,
        );

        return $this->secureView('logistics::van-sale.done');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function secureView(string $view, array $data = []): Response
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control'          => 'no-store, private',
            'Pragma'                 => 'no-cache',
            'Referrer-Policy'        => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options'        => 'DENY',
        ]);
    }
}
