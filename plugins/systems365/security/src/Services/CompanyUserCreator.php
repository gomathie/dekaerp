<?php

namespace Systems365\Security\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Filament\Resources\UserResource;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Models\User;
use Systems365\Security\Settings\UserSettings;
use Systems365\Security\Support\InvitationLanguage;
use Systems365\Support\Services\CompanyContext;

class CompanyUserCreator
{
    public const LANG = 'security::filament/resources/user/actions/add-user';

    public static function available(): bool
    {
        $actor = auth()->user();
        $companyId = (int) current_company_id();

        // The shortcut belongs to the active company's administrator, never an all-company session.
        return $actor instanceof User && $actor->is_active && ! $actor->trashed()
            && ! $actor->isSuperAdmin() && ! $actor->isMultiCompanyAdmin()
            && $companyId > 0 && $actor->isCompanyAdmin($companyId)
            && app(CompanyContext::class)->mayWriteTo($companyId)
            && $actor->hasPermissionInCompany('create_security_user', $companyId);
    }

    /** @return array<int, string> */
    public static function roleOptions(): array
    {
        $templates = array_map(mb_strtolower(...), array_keys(RoleTemplateProvisioner::TEMPLATES));

        return array_filter(UserResource::assignableRoleOptions(), fn (string $name): bool => in_array(mb_strtolower($name), $templates, true));
    }

    public function add(array $data): User|Invitation
    {
        // Visibility and browser-supplied company, role and account flags are not authority.
        if (! static::available()) {
            throw ValidationException::withMessages(['email' => __(self::LANG.'.denied')]);
        }
        $actor = auth()->user();
        $companyId = (int) current_company_id();
        $data = Validator::make($data, [
            'mode'     => ['required', Rule::in(['invite', 'password'])],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'roles'    => ['required', 'integer', Rule::in(array_keys(static::roleOptions()))],
            'name'     => ['required_if:mode,password', 'nullable', 'string', 'max:255'],
            'password' => ['required_if:mode,password', 'nullable', 'string', 'min:8', 'max:255', 'confirmed'],
            // U145: only a supported language reaches the invitation.
            'language' => ['nullable', 'string', Rule::in(array_keys(InvitationLanguage::options()))],
        ])->validate();
        $roleIds = [(int) $data['roles']];
        UserResource::ensureAdminRoleConstraints(null, $roleIds);
        app(MultiCompanyAdminService::class)->assertUserAssignment($actor, null, $roleIds, [$companyId], $companyId);

        if ($data['mode'] === 'invite') {
            // A forged mode may not bypass the platform's invitation switch.
            if (! settings(UserSettings::class)->enable_user_invitation) {
                throw ValidationException::withMessages(['mode' => __(self::LANG.'.invitations-disabled')]);
            }
            $invitation = app(UserInvitationService::class)->create($actor, $data['email'], $companyId, $roleIds, $data['language'] ?? null);
            app(CompanyAdministratorInviter::class)->sendAfterCommit($invitation, $actor);

            return $invitation;
        }

        $capacity = app(SeatCapacityService::class);

        return $capacity->withLockedCompany($companyId, function () use ($actor, $companyId, $roleIds, $data, $capacity): User {
            // The reservation and membership share the existing company lock and capacity rule.
            $capacity->assertCanAttachMembership($companyId);
            // Switching from an invitation to a password must not leave a second reserved seat behind.
            if (Invitation::query()->where('default_company_id', $companyId)->pending()
                ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($data['email']))])->exists()) {
                throw ValidationException::withMessages(['email' => __(self::LANG.'.pending')]);
            }
            $user = User::query()->create([
                'name'                => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
                'creator_id'          => $actor->id, 'default_company_id' => $companyId,
                'language'            => config('app.locale'), 'is_active' => true,
                'resource_permission' => PermissionType::GLOBAL, 'must_change_password' => true,
            ]);
            $user->allowedCompanies()->sync([$companyId]);
            app(TenantRoleAssigner::class)->sync($user, $roleIds, [$companyId]);
            app(SecurityAuditLogger::class)->record('security.user.created', $user, $actor, $companyId,
                after: app(MultiCompanyAdminService::class)->userSnapshot($user));

            return $user;
        });
    }
}
