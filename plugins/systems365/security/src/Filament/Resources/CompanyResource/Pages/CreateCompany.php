<?php

namespace Systems365\Security\Filament\Resources\CompanyResource\Pages;

use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdministratorInviter;
use Systems365\Security\Services\CompanyOnboarding;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Filament\Resources\CompanyResource\Pages\CreateCompany as BaseCreateCompany;

class CreateCompany extends BaseCreateCompany
{
    use ChecksPagePermission;

    protected static string $resource = CompanyResource::class;

    protected static string $lang = 'security::filament/resources/company.pages.create.administrator';

    // Keep Filament's relationship saves in the same outer transaction. Mail
    // registered after commit cannot leave before the whole page is durable.
    protected ?bool $hasDatabaseTransactions = true;

    protected ?array $onboardingResult = null;

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        if (! $actor instanceof User) {
            abort(403);
        }

        $email = trim((string) ($this->data['administrator_email'] ?? ''));
        $this->onboardingResult = app(CompanyOnboarding::class)->create(
            $actor,
            $data,
            $email === '' ? null : $email,
            (string) ($this->data['administrator_password'] ?? ''),
            (bool) ($this->data['administrator_must_change_password'] ?? true),
            (string) ($this->data['administrator_name'] ?? ''),
            // Read by plugins listening to CompanyOnboarded (CR-4: the plan).
            $this->visibleFormData(),
            // The invitation email's language (U145).
            (string) ($this->data['administrator_language'] ?? '') ?: null,
        );

        return $this->onboardingResult['company'];
    }

    /**
     * The form's values without those of fields it no longer shows.
     *
     * Production, 2026-12-11: choosing a plan and then switching the account
     * to Test hid the plan field but kept its value, so onboarding refused
     * "a test company cannot start a plan" on a field nobody could see, and
     * Create rolled back with no message. A hidden field is not a choice.
     *
     * @return array<string, mixed>
     */
    protected function visibleFormData(): array
    {
        $data = $this->data ?? [];
        $hidden = array_diff_key(
            $this->form->getFlatFields(withHidden: true),
            $this->form->getFlatFields(withHidden: false),
        );

        return array_diff_key($data, $hidden);
    }

    protected function afterCreate(): void
    {
        if (! $this->onboardingResult) {
            return;
        }

        $email = trim((string) ($this->data['administrator_email'] ?? ''));
        $email = $email === '' ? (string) $this->getRecord()->email : $email;

        if ($this->onboardingResult['password']) {
            $lang = 'security::filament/resources/company.pages.administrator-account.created';
            Notification::make('companyAdministratorPasswordSet')
                ->title(__($lang.'.title'))
                ->body(__($lang.'.body', ['email' => $email]))
                ->success()->send();

            return;
        }

        if ($this->onboardingResult['outcome'] === CompanyAdministratorInviter::DISABLED) {
            return;
        }

        Notification::make('companyAdministratorInvited')
            ->title(__(static::$lang.'.invited.title'))
            ->body(__(static::$lang.'.invited.body', ['email' => $email]))
            ->success()->send();
    }
}
