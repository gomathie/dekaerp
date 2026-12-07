<?php

namespace Systems365\Logistics\Support;

use Systems365\Support\Services\SequenceService;

/**
 * Reference numbers for logistics records, always per company.
 *
 * SequenceService::next() falls back to - and creates - a counter shared by all
 * companies when a company has none, so the company's own counter is ensured
 * first.
 */
class LogisticsSequences
{
    public const SHIPMENT = 'logistics.shipment';

    public const TRIP = 'logistics.trip';

    public const WAYBILL = 'logistics.waybill';

    public const CODES = [self::SHIPMENT, self::TRIP, self::WAYBILL];

    public static function defaults(string $code): array
    {
        return match ($code) {
            // SHP-260001 (owner, 2026-12-07); SHP-2026-00001 until then.
            self::SHIPMENT => ['name' => 'Logistics Shipment', ...SequenceService::modernFormat('SHP')],
            self::TRIP     => ['name' => 'Logistics Trip', ...SequenceService::modernFormat('TRP')],
            self::WAYBILL  => ['name' => 'Logistics Waybill', ...SequenceService::modernFormat('WB')],
        };
    }

    public static function ensure(string $code, int $companyId): void
    {
        SequenceService::ensure($code, $companyId, static::defaults($code));
    }

    public static function next(string $code, int $companyId): string
    {
        static::ensure($code, $companyId);

        return SequenceService::next($code, $companyId, static::defaults($code));
    }
}
