<?php

namespace Systems365\Procedure\Filament;

use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Services\FieldNotes;
use Systems365\Procedure\Services\ProcedureChecks;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * The Procedures card on the Overview and its Needs attention items (plan 12
 * Task 7, D-SOP-7, D-SOP-8).
 *
 * The card is for editors of the current company only
 * (ProceduresAccess::mayEdit: the grant, membership, then the permission):
 * it counts the whole company's checks and unreviewed notes. Needs
 * attention also tells an owner who is not an editor about their own
 * overdue procedures, and nothing else. Every count filters the current
 * company explicitly (ProcedureChecks, FieldNotes), never another.
 */
class OverviewCard
{
    protected const LANG = 'procedures::checks-and-notes.overview';

    public static function visible(): bool
    {
        $companyId = ProceduresAccess::currentCompanyId();

        return $companyId !== null && ProceduresAccess::mayEdit(static::user(), $companyId);
    }

    /**
     * Whether the Needs attention section has anything to say to this
     * person: an editor, or a reader who owns procedures.
     */
    public static function attentionVisible(): bool
    {
        $companyId = ProceduresAccess::currentCompanyId();

        return $companyId !== null && ProceduresAccess::mayRead(static::user(), $companyId);
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $companyId = (int) ProceduresAccess::currentCompanyId();
        $checks = app(ProcedureChecks::class);

        $overdue = $checks->overdueCount($companyId);
        $due = $checks->due($companyId)->count() - $overdue;
        $notes = app(FieldNotes::class)->openCount($companyId);

        return [
            'label' => __(self::LANG.'.label'),
            'url'   => Library::getUrl(),
            'items' => [
                ['label' => __(self::LANG.'.overdue'), 'value' => number_format($overdue), 'tone' => $overdue > 0 ? 'danger' : null],
                ['label' => __(self::LANG.'.due-soon'), 'value' => number_format(max(0, $due)), 'tone' => $due > 0 ? 'warning' : null],
                ['label' => __(self::LANG.'.notes'), 'value' => number_format($notes), 'tone' => $notes > 0 ? 'warning' : null],
            ],
        ];
    }

    /**
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    public static function attention(): array
    {
        $companyId = ProceduresAccess::currentCompanyId();
        $user = static::user();

        if ($companyId === null || ! $user instanceof User || ! ProceduresAccess::mayRead($user, $companyId)) {
            return [];
        }

        $checks = app(ProcedureChecks::class);
        $isEditor = ProceduresAccess::mayEdit($user, $companyId);

        // An editor sees the company's overdue checks; an owner who is not
        // an editor only their own (D-SOP-7: "for the owner and for editors").
        $overdue = $checks->overdueCount($companyId, $isEditor ? null : (int) $user->getKey());

        // The key is the mobile app's stable id for the item (GET attention).
        $items = [[
            'key'   => 'procedures_overdue',
            'label' => trans_choice(self::LANG.'.attention-overdue', $overdue, ['count' => $overdue]),
            'count' => $overdue,
            'url'   => Library::getUrl(),
            'tone'  => 'danger',
        ]];

        if ($isEditor) {
            $notes = app(FieldNotes::class)->openCount($companyId);

            $items[] = [
                'key'   => 'procedure_notes_open',
                'label' => trans_choice(self::LANG.'.attention-notes', $notes, ['count' => $notes]),
                'count' => $notes,
                'url'   => Library::getUrl(),
                'tone'  => 'warning',
            ];
        }

        return $items;
    }

    protected static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
