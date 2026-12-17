<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Logistics\Models\OfflineSubmission;

/**
 * Duplicate-safe driver submissions (plan 13 WF-12 / plan 12 MA-D6).
 * The same client id returns the stored result. Mobile Money captured
 * this way stays pending; this service never verifies a payment.
 */
class OfflineCapture
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  callable(): array<string, mixed>  $writer
     * @return array<string, mixed>
     */
    public function accept(int $companyId, string $clientId, string $kind, array $payload, callable $writer): array
    {
        $clientId = trim($clientId);

        if ($clientId === '' || strlen($clientId) > 64) {
            throw ValidationException::withMessages([
                'client_id' => __('logistics::loading.errors.client-id'),
            ]);
        }

        // Claim the client id first, inside one transaction with the write.
        // Reading, writing and then inserting let two retries arriving
        // together both pass the read and both post a sale (review
        // 2026-12-16). ON CONFLICT DO NOTHING makes the second retry wait for
        // the first to commit; it then finds the row and replays its result.
        return DB::transaction(function () use ($companyId, $clientId, $kind, $payload, $writer): array {
            $now = now();

            $claimed = DB::table('logistics_offline_submissions')->insertOrIgnore([
                'client_id'    => $clientId,
                'kind'         => $kind,
                'payload_hash' => hash('sha256', json_encode($payload)),
                'state'        => 'processing',
                'company_id'   => $companyId,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            $submission = OfflineSubmission::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('client_id', $clientId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($claimed === 0) {
                return $submission->result ?? ['replayed' => true];
            }

            $result = $writer();

            if (($payload['momo_reference'] ?? null) !== null) {
                $result['momo_state'] = 'pending';
            }

            $submission->forceFill([
                'result' => $result,
                'state'  => 'accepted',
            ])->save();

            return $result;
        });
    }
}
