<?php

namespace Systems365\Procedure\Policies;

use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * Spaces and folders: the library's shelves (D-SOP-2). Arranged by the
 * people who edit procedures (update_procedure_procedure), in the record's
 * own company. They have no Shield permission of their own: D-SOP-14 names
 * none, and a box on the Roles screen that only duplicates "edit
 * procedures" would be one more setting (SpaceResource is excluded from
 * Shield).
 *
 * A shelf that still holds a procedure is not deleted: a procedure is
 * archived, never removed with its shelf, and the database refuses it too
 * (procedures_procedures.folder_id restricts).
 */
class SpacePolicy
{
    public function viewAny(User $user): bool
    {
        return ProceduresAccess::mayEdit($user, ProceduresAccess::currentCompanyId());
    }

    public function view(User $user, Space|Folder $record): bool
    {
        return ProceduresAccess::mayEdit($user, (int) $record->company_id);
    }

    public function create(User $user): bool
    {
        return ProceduresAccess::mayEdit($user, ProceduresAccess::currentCompanyId());
    }

    public function update(User $user, Space|Folder $record): bool
    {
        return ProceduresAccess::mayEdit($user, (int) $record->company_id);
    }

    public function delete(User $user, Space|Folder $record): bool
    {
        return ProceduresAccess::mayEdit($user, (int) $record->company_id)
            && static::isEmpty($record);
    }

    /**
     * No procedure in it or any folder below it, in any state. Read past the
     * scopes: an archived or draft procedure the person cannot see still
     * holds the shelf.
     */
    public static function isEmpty(Space|Folder $record): bool
    {
        $folderIds = $record instanceof Space
            ? Folder::withoutGlobalScopes()->where('space_id', $record->getKey())->pluck('id')->all()
            : static::folderAndBelow($record);

        return $folderIds === []
            || ! Procedure::withoutGlobalScopes()->whereIn('folder_id', $folderIds)->exists();
    }

    /**
     * @return list<int>
     */
    protected static function folderAndBelow(Folder $folder): array
    {
        $all = Folder::withoutGlobalScopes()
            ->where('space_id', $folder->space_id)
            ->get(['id', 'parent_id'])
            ->groupBy(fn (Folder $row): int => (int) $row->parent_id);

        $ids = [];
        $queue = [(int) $folder->getKey()];

        while ($queue !== []) {
            $id = array_shift($queue);

            if (isset($ids[$id])) {
                continue;
            }

            $ids[$id] = true;

            foreach ($all->get($id, collect()) as $child) {
                $queue[] = (int) $child->id;
            }
        }

        return array_keys($ids);
    }
}
