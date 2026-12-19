<?php

namespace Systems365\Support\Services;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The one rule for API writes that a phone may send twice (2026-12-19).
 * Every endpoint that takes an `Idempotency-Key` goes through run(); do not
 * write a second claim table or a check-then-insert beside it.
 *
 * - A key is stored only with a successful write, in the same transaction.
 *   A refusal or a server error stores nothing, so the same key can be sent
 *   again (contract with the app, 2026-12-18).
 * - The same key and body answers with the first record and writes nothing.
 * - The same key with another body, another person or a record deleted since
 *   answers 409: writing again would repeat something already done.
 * - Keys are kept per company and scope, so two companies never meet.
 *
 * Who may write is the caller's job, checked before run(): a replay shows a
 * record too.
 */
class IdempotentWrites
{
    public const TABLE = 'support_api_idempotency_keys';

    /**
     * @param  array<string, mixed>  $body  what the request asks for; a file is named by its content hash
     * @param  Closure(): int  $write  writes the record and returns its id
     * @param  Closure(int, bool): ?JsonResponse  $respond  (id, replayed); null when the record no longer exists
     * @param  ?string  $key  a key the body carries under its own name (a shift's submission_key); otherwise the header's
     */
    public function run(Request $request, int $companyId, string $scope, array $body, Closure $write, Closure $respond, ?string $key = null): JsonResponse
    {
        $key ??= $this->key($request);
        $hash = $this->hash($body);

        return DB::transaction(function () use ($companyId, $scope, $key, $hash, $write, $respond): JsonResponse {
            // Claim first. A concurrent twin waits here until the first
            // commits, then finds the key taken. Never check, then insert.
            if ($key !== null && $this->claim($companyId, $scope, $key, $hash) === 0) {
                return $this->replay($companyId, $scope, $key, $hash, $respond);
            }

            // Some writes below are query updates, which fire no model event
            // for the read-only guard (CR-10), so it is asked here for all.
            CompanyWrites::assertAllowed($companyId);

            $id = $write();

            if ($key !== null) {
                $this->row($companyId, $scope, $key)->update(['result_id' => $id, 'updated_at' => now()]);
            }

            return $respond($id, false) ?? abort(404);
        });
    }

    private function claim(int $companyId, string $scope, string $key, string $hash): int
    {
        return DB::table(self::TABLE)->insertOrIgnore([
            'company_id'      => $companyId,
            'user_id'         => Auth::id(),
            'scope'           => $scope,
            'idempotency_key' => $key,
            'request_hash'    => $hash,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }

    private function replay(int $companyId, string $scope, string $key, string $hash, Closure $respond): JsonResponse
    {
        $previous = $this->row($companyId, $scope, $key)->first();

        abort_unless(
            $previous !== null && $previous->result_id !== null && hash_equals($previous->request_hash, $hash),
            409,
            __('support::api.idempotency.conflict'),
        );

        return $respond((int) $previous->result_id, true) ?? abort(409, __('support::api.idempotency.conflict'));
    }

    private function row(int $companyId, string $scope, string $key)
    {
        return DB::table(self::TABLE)
            ->where('company_id', $companyId)
            ->where('scope', $scope)
            ->where('idempotency_key', $key);
    }

    private function key(Request $request): ?string
    {
        $key = $request->header('Idempotency-Key');

        if ($key === null || trim($key) === '') {
            return null;
        }

        abort_if(mb_strlen($key) > 255, 422, __('support::api.idempotency.key-too-long'));

        return $key;
    }

    /**
     * Fingerprint of the request and who sent it. Values are compared as
     * text in key order, so 5 and "5" are the same body.
     *
     * @param  array<string, mixed>  $body
     */
    private function hash(array $body): string
    {
        return hash('sha256', json_encode($this->normalise($body + ['__user' => Auth::id()]), JSON_THROW_ON_ERROR));
    }

    private function normalise(mixed $value): mixed
    {
        if (is_array($value)) {
            ksort($value);

            return array_map($this->normalise(...), $value);
        }

        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? '1' : '0',
            default         => (string) $value,
        };
    }
}
