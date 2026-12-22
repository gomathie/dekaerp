<?php

namespace Systems365\WaterFactory\Http\Controllers\API\V1;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
     * A list of permissions means any one of them is enough (a loader
     * reads the gate form with the load right alone, 2026-12-22).
     *
     * @param  string|array<int, string>  $permission
     * @param  Closure(int): JsonResponse  $callback
     */
    protected function inFactory(Request $request, string|array $permission, Closure $callback): JsonResponse
    {
        return WebSession::during($request->user(), function () use ($request, $permission, $callback): JsonResponse {
            $companyId = (int) current_company_id();

            abort_unless(
                WaterFactoryAccess::enabledFor($companyId) && $request->user()->canAny((array) $permission),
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

    /**
     * When something happened, as the phone says: from 72 hours back to 5
     * minutes ahead. A record kept offline is sent later, and without its
     * own time it would carry the sending time.
     */
    protected function phoneTime(?string $value, string $message): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        $at = Carbon::parse($value);

        abort_if($at->gt(now()->addMinutes(5)) || $at->lt(now()->subHours(72)), 422, $message);

        return $at;
    }

    /** Money and quantities travel as strings (agreed with the app). */
    protected function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
