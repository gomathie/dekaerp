<?php

namespace Systems365\Support\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Models\Letter;
use Systems365\Support\Policies\Concerns\ChecksCompanyPermission;

/**
 * Letters (HiTrace, user 2026-12-22: "privy to company admins as they are
 * administrative documents", plus a permission any role can be given).
 *
 * The same rule as numbering (ChecksCompanyPermission): installation staff
 * holding the permission, or a member of the letter's company whose role
 * grants it there. Company Admin gets the permissions from its baseline
 * (CompanyAdminRoleProvisioner). Everyone else is refused.
 *
 * Agreements and legal documents are gated apart (user, 2026-12-24: "that
 * way the agreements and legal can be gated"): they need the
 * <action>_agreement_support_letter rights, ordinary letters the
 * <action>_support_letter rights, and holding one set opens nothing of the
 * other. permission() is the one place that picks the set from the type.
 *
 * LetterWriter asks these same methods again before every write, because
 * the super-admin Gate::before skips policies and a Livewire call can be
 * forged.
 */
class LetterPolicy
{
    use ChecksCompanyPermission;
    use HandlesAuthorization;

    public function __construct(protected MultiCompanyAdminService $administration) {}

    /**
     * The permission for an action on a kind of document: the type decides,
     * never the screen or the tab.
     */
    public static function permission(string $action, LetterType|string|null $type): string
    {
        $value = $type instanceof LetterType ? $type->value : (string) $type;

        return in_array($value, LetterType::agreementValues(), true)
            ? $action.'_agreement_support_letter'
            : $action.'_support_letter';
    }

    /** The list opens to whoever may list either kind. */
    public function viewAny(User $user): bool
    {
        return $this->mayListKind($user, current_company_id(), false)
            || $this->mayListKind($user, current_company_id(), true);
    }

    /** May this person list letters (false) or agreements (true) there? */
    public function mayListKind(User $user, ?int $companyId, bool $agreements): bool
    {
        return $this->mayManage($user, $agreements ? 'view_any_agreement_support_letter' : 'view_any_support_letter', $companyId);
    }

    public function view(User $user, Letter $letter): bool
    {
        return $this->mayManage($user, static::permission('view', $letter->type), (int) $letter->company_id);
    }

    /** The New buttons: shown when either kind may be created. */
    public function create(User $user): bool
    {
        return $this->createIn($user, current_company_id(), LetterType::LETTER)
            || $this->createIn($user, current_company_id(), LetterType::AGREEMENT);
    }

    public function createIn(User $user, ?int $companyId, LetterType|string|null $type = null): bool
    {
        return $this->mayManage($user, static::permission('create', $type ?? LetterType::LETTER), $companyId);
    }

    public function update(User $user, Letter $letter): bool
    {
        return $this->mayManage($user, static::permission('update', $letter->type), (int) $letter->company_id);
    }

    /** Editing in the letter's company with the rights of the given type. */
    public function updateAs(User $user, Letter $letter, LetterType|string $type): bool
    {
        return $this->mayManage($user, static::permission('update', $type), (int) $letter->company_id);
    }

    /**
     * Editing the company's letterhead (2026-12-24) uses the letter edit
     * right in that company: whoever may change its letters may change the
     * paper they print on. No permission of its own, which no role would
     * hold.
     */
    public function updateLetterheadIn(User $user, ?int $companyId): bool
    {
        return $this->mayManage($user, 'update_support_letter', $companyId);
    }

    public function delete(User $user, Letter $letter): bool
    {
        return $this->mayManage($user, static::permission('delete', $letter->type), (int) $letter->company_id);
    }

    /**
     * Bulk delete stays with installation staff, as for numbering; the bulk
     * action also checks delete() on every row.
     */
    public function deleteAny(User $user): bool
    {
        return $this->isInstallationStaff($user) && $user->can('delete_any_support_letter');
    }
}
