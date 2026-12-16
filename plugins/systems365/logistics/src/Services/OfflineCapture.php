<?php

namespace Systems365\Logistics\Services;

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

        $existing = OfflineSubmission::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('client_id', $clientId)
            ->first();

        if ($existing) {
            return $existing->result ?? ['replayed' => true];
        }

        $result = $writer();

        if (($payload['momo_reference'] ?? null) !== null) {
            $result['momo_state'] = 'pending';
        }

        OfflineSubmission::query()->create([
            'client_id'    => $clientId,
            'kind'         => $kind,
            'payload_hash' => hash('sha256', json_encode($payload)),
            'result'       => $result,
            'state'        => 'accepted',
            'company_id'   => $companyId,
        ]);

        return $result;
    }
}
