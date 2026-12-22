<?php

namespace Systems365\WaterFactory\Http\Controllers\API\V1;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\WebSession;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

abstract class Controller
{
    /**
     * The factory services read the person from the web guard. The plugin
     * middleware only asks the company's grant, so the company's own switch
     * and the permission are asked here, before any record is named.
     *
     * @param  Closure(int): JsonResponse  $callback
     */
    protected function inFactory(Request $request, string $permission, Closure $callback): JsonResponse
    {
        return WebSession::during($request->user(), function () use ($request, $permission, $callback): JsonResponse {
            $companyId = (int) current_company_id();

            abort_unless(
                WaterFactoryAccess::enabledFor($companyId) && $request->user()->can($permission),
                403,
                __('water-factory::exceptions.not-allowed'),
            );

            return $callback($companyId);
        });
    }

    /**
     * Every phone write names its key: it is both the service's submission
     * key and the IdempotentWrites claim, so a double tap writes once.
     */
    protected function key(Request $request): string
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));

        abort_if($key === '' || mb_strlen($key) > 255, 422, __('water-factory::api.key-required'));

        return $key;
    }

    protected function company(int $companyId): Company
    {
        return Company::query()->findOrFail($companyId);
    }

    /** Money and quantities travel as strings (agreed with the app). */
    protected function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
