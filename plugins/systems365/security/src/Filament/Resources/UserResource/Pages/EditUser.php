<?php

namespace Systems365\Security\Filament\Resources\UserResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Filament\Resources\UserResource;
use Systems365\Security\Filament\Resources\UserResource\Pages\Concerns\NamesInvalidFields;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Security\Services\SecurityAuditLogger;
use Systems365\Security\Services\TenantRoleAssigner;
use Systems365\Security\Settings\UserSettings;

class EditUser extends EditRecord
{
    use NamesInvalidFields;

    protected static string $resource = UserResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected array $administrationBefore = [];

    protected function getSavedNotification(): Notification
    {
        return Notification::make()
            ->success()
            ->title(__('security::filament/resources/user/pages/edit-user.notification.title'))
            ->body(__('security::filament/resources/user/pages/edit-user.notification.body'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('changePassword')
                ->label(__('security::filament/resources/user/pages/edit-user.header-actions.change-password.label'))
                ->visible(fn (UserSettings $userSettings) => $userSettings->enable_reset_password)
                ->action(function (User $record, array $data): void {
                    $record->update([
                        'password' => Hash::make($data['new_password']),
                    ]);

                    Notification::make()
                        ->title(__('security::filament/resources/user/pages/edit-user.header-actions.change-password.notification.title'))
                        ->body(__('security::filament/resources/user/pages/edit-user.header-actions.change-password.notification.body'))
                        ->success()
                        ->send();
                })
                ->schema([
                    TextInput::make('new_password')
                        ->password()
                        ->revealable()
                        ->label(__('security::filament/resources/user/pages/edit-user.header-actions.change-password.form.new-password'))
                        ->required()
                        ->rule(Password::default()),
                    TextInput::make('new_password_confirmation')
                        ->password()
                        ->revealable()
                        ->label(__('security::filament/resources/user/pages/edit-user.header-actions.change-password.form.confirm-new-password'))
                        ->rule('required', fn ($get) => (bool) $get('new_password'))
                        ->same('new_password'),
                ])
                ->icon('heroicon-o-key'),
            ViewAction::make(),
            DeleteAction::make()
                ->before(function (DeleteAction $action, User $record): void {
                    if (! self::getResource()::canDeleteUser($record)) {
                        Notification::make()
                            ->danger()
                            ->title(__('security::filament/resources/user/pages/edit-user.header-actions.delete.notification.error.title'))
                            ->body(__('security::filament/resources/user/pages/edit-user.header-actions.delete.notification.error.body'))
                            ->send();

                        $action->cancel();
                    }
                })
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('security::filament/resources/user/pages/edit-user.header-actions.delete.notification.title'))
                        ->body(__('security::filament/resources/user/pages/edit-user.header-actions.delete.notification.body'))
                ),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $partner = $this->record?->partner;

        if (! $partner) {
            return $data;
        }

        return [
            ...$data,
            ...$partner->toArray(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $roleIds = (array) ($this->form->getRawState()['roles'] ?? []);

        /*
         * Both administration roles need `global`, exactly as CreateUser has
         * always done it. Company Admin was missing here, so promoting an
         * existing restricted user to Company Admin left them on `individual`
         * while creating or inviting one left them on `global` - two different
         * Users pages for the same role. Pinned by
         * ResourcePermissionMismatchCharacterizationTest.
         */
        if (
            app(MultiCompanyAdminService::class)->includesMultiCompanyAdminRole($roleIds)
            || app(MultiCompanyAdminService::class)->includesCompanyAdminRole($roleIds)
        ) {
            $data['resource_permission'] = PermissionType::GLOBAL;
        }

        if (! (Auth::id() === $this->record->id && array_key_exists('resource_permission', $data))) {
            return $data;
        }

        $submittedPermission = $data['resource_permission'];

        if ($submittedPermission instanceof PermissionType) {
            $submittedPermission = $submittedPermission->value;
        }

        $currentPermission = $this->record->resource_permission?->value;

        if ((string) $submittedPermission !== (string) $currentPermission) {
            throw ValidationException::withMessages([
                'resource_permission' => __('security::filament/resources/user.form.sections.permissions.fields.resource-permission-self-change-disabled'),
            ]);
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        $state = $this->form->getRawState();
        $roleIds = (array) ($state['roles'] ?? []);
        $companyIds = (array) ($state['allowed_companies'] ?? []);
        $defaultCompanyId = $state['default_company_id'] ?? null;

        UserResource::ensureAdminRoleConstraints($this->record, $roleIds);
        UserResource::ensureUserAssignmentConstraints(
            $this->record,
            $roleIds,
            $companyIds,
            $defaultCompanyId ? (int) $defaultCompanyId : null,
        );

        /*
         * Seats (D-SAAS-03): only a *newly added* company consumes a seat.
         * Re-saving a form for a company the person already belongs to must not
         * be blocked by a full company.
         */
        $capacity = app(SeatCapacityService::class);
        $currentCompanyIds = app(MultiCompanyAdminService::class)->assignedCompanyIds($this->record);

        foreach (array_diff(array_unique(array_map('intval', $companyIds)), $currentCompanyIds) as $companyId) {
            if ($companyId > 0) {
                $capacity->assertCanAttachMembership($companyId);
            }
        }

        $this->administrationBefore = app(MultiCompanyAdminService::class)->userSnapshot($this->record);
    }

    protected function afterSave(): void
    {
        /*
         * Written before the audit snapshot below, so a role change is recorded
         * as part of this save rather than disappearing from the before/after.
         * TenantRoleAssigner needs the memberships as they stand *after* the
         * form's company selection was persisted, which is why this is here and
         * not in mutateFormDataBeforeSave().
         */
        app(TenantRoleAssigner::class)->sync(
            $this->record,
            (array) ($this->form->getRawState()['roles'] ?? []),
            app(MultiCompanyAdminService::class)->assignedCompanyIds($this->record),
        );

        $this->record->unsetRelation('roles');

        $administration = app(MultiCompanyAdminService::class);
        $after = $administration->userSnapshot($this->record->refresh());

        if ($after === $this->administrationBefore) {
            return;
        }

        $audit = app(SecurityAuditLogger::class);
        $audit->record(
            'security.user.administration_updated',
            $this->record,
            companyId: $this->record->default_company_id,
            before: $this->administrationBefore,
            after: $after,
        );

        if (($this->administrationBefore['role_ids'] ?? []) !== $after['role_ids']) {
            $audit->record(
                'security.user.roles_updated',
                $this->record,
                companyId: $this->record->default_company_id,
                before: ['role_ids' => $this->administrationBefore['role_ids'] ?? []],
                after: ['role_ids' => $after['role_ids']],
            );
        }

        if (($this->administrationBefore['company_ids'] ?? []) !== $after['company_ids']) {
            $audit->record(
                'security.user.companies_updated',
                $this->record,
                companyId: $this->record->default_company_id,
                before: ['company_ids' => $this->administrationBefore['company_ids'] ?? []],
                after: ['company_ids' => $after['company_ids']],
            );
        }
    }
}
