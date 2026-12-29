<?php

namespace Systems365\Procedure\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Support\ProceduresAccess;

/**
 * The four spaces every company with Procedures starts with (user,
 * 2026-12-24: "by default there should be a space for company rules, legal
 * and agreements, letters, and Guides/procedure/SOP").
 *
 * Given once per company, then never again: procedures_company_settings
 * .default_spaces_at records that it happened. Spaces have no soft delete,
 * so without that mark a space the company deleted on purpose would come
 * back on the next grant change. A space already there under the same name
 * (any case) is kept as it is and not duplicated; nothing is renamed or
 * moved. Names are stored in English like any space a person types: a
 * space is the company's own data and is renamed on the Spaces page.
 *
 * Written past the scopes with an explicit company_id (not fillable), so the
 * acting user's company never decides where a space lands. A read-only
 * company's guard refuses the space insert with a ValidationException; the
 * mark is written in the same transaction, so the company is offered the
 * spaces again once it is writable.
 */
class DefaultSpaces
{
    /**
     * The two names the Library also lists letters under (2026-12-26).
     */
    public const AGREEMENTS = 'Legal and agreements';

    public const LETTERS = 'Letters';

    /**
     * name => [icon, sort]. Every icon is in SpaceResource::ICONS, so the
     * library can draw it.
     *
     * @var array<string, array{0: string, 1: int}>
     */
    public const SPACES = [
        'Company rules'         => ['heroicon-o-shield-check', 1],
        self::AGREEMENTS        => ['heroicon-o-scale', 2],
        self::LETTERS           => ['heroicon-o-envelope', 3],
        'Guides and procedures' => ['heroicon-o-book-open', 4],
    ];

    /**
     * The number of spaces created. Zero when the company lacks Procedures,
     * was already given its spaces, or already has all four names.
     */
    public function ensureFor(int $companyId): int
    {
        if (! Schema::hasTable('procedures_company_settings') || ! ProceduresAccess::enabledFor($companyId)) {
            return 0;
        }

        return DB::transaction(function () use ($companyId): int {
            $done = DB::table('procedures_company_settings')
                ->where('company_id', $companyId)
                ->whereNotNull('default_spaces_at')
                ->lockForUpdate()
                ->exists();

            if ($done) {
                return 0;
            }

            $existing = Space::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->pluck('name')
                ->map(fn (string $name): string => mb_strtolower(trim($name)))
                ->all();

            $created = 0;

            foreach (self::SPACES as $name => [$icon, $sort]) {
                if (in_array(mb_strtolower($name), $existing, true)) {
                    continue;
                }

                $space = new Space(['name' => $name, 'icon' => $icon, 'sort' => $sort]);
                $space->forceFill(['company_id' => $companyId])->save();
                $created++;
            }

            DB::table('procedures_company_settings')->upsert(
                [['company_id' => $companyId, 'default_spaces_at' => now(), 'created_at' => now(), 'updated_at' => now()]],
                ['company_id'],
                ['default_spaces_at', 'updated_at'],
            );

            return $created;
        });
    }
}
