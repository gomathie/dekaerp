<?php

namespace Systems365\Support\Services;

/**
 * The company-write check for writes that are not model saves.
 *
 * Platform billing refuses writes into a read-only company from the
 * Eloquent creating, saving and deleting events. A query update or delete
 * fires none of them, so a user action that writes only by query went
 * through in a locked company (CR-10 write-path inventory, 2026-12-14).
 * Such an action calls assertAllowed() with the record's company before it
 * writes. Listeners refuse by throwing; support names none, because
 * platform-billing depends on support, not the other way round.
 *
 * Writes that run after a model save of the same company in the same
 * transaction do not need it: the save is checked first.
 */
class CompanyWrites
{
    public const WRITING = 'support.company.writing';

    public static function assertAllowed(int $companyId): void
    {
        event(self::WRITING, [$companyId]);
    }
}
