<?php

namespace Systems365\Security\Filament\Resources\UserResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Services\CompanyUserCreator;
use Systems365\Security\Settings\UserSettings;
use Systems365\Security\Support\InvitationLanguage;

class AddCompanyUserAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'addCompanyUser';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $lang = CompanyUserCreator::LANG;
        $this->label(__($lang.'.title'))->icon('heroicon-o-user-plus')
            ->visible(fn (): bool => CompanyUserCreator::available())
            ->schema([
                Select::make('mode')->label(__($lang.'.mode'))->options(fn (): array => [
                    ...(settings(UserSettings::class)->enable_user_invitation ? ['invite' => __($lang.'.invite')] : []),
                    'password' => __($lang.'.password'),
                ])->default(fn (): string => settings(UserSettings::class)->enable_user_invitation ? 'invite' : 'password')
                    ->required()->live()
                    ->helperText(fn (Get $get): string => __($lang.($get('mode') === 'invite' ? '.invite-help' : '.password-help'))),
                TextInput::make('name')->label(__('security::filament/resources/user.form.sections.general-information.fields.name'))
                    ->required(fn (Get $get): bool => $get('mode') === 'password')
                    ->visible(fn (Get $get): bool => $get('mode') === 'password')->maxLength(255),
                TextInput::make('email')->label(__('security::filament/resources/user.form.sections.general-information.fields.email'))
                    ->email()->required()->maxLength(255)->unique('users', 'email'),
                // U137: no preselected role. "Standard Employee" was easy to
                // leave unchanged, so people were added with the wrong access.
                Select::make('roles')->label(__($lang.'.role'))->options(fn (): array => CompanyUserCreator::roleOptions())
                    ->searchable()->preload()->required(),
                // U145: the invitation email's language. Invitation only.
                InvitationLanguage::field(fn (): ?int => current_company_id())
                    ->visible(fn (Get $get): bool => $get('mode') === 'invite'),
                TextInput::make('password')->label(__('security::filament/resources/user.form.sections.general-information.fields.password'))
                    ->password()->revealable(filament()->arePasswordsRevealable())->minLength(8)->maxLength(255)
                    ->required(fn (Get $get): bool => $get('mode') === 'password')
                    ->visible(fn (Get $get): bool => $get('mode') === 'password'),
                TextInput::make('password_confirmation')->label(__('security::filament/resources/user.form.sections.general-information.fields.password-confirmation'))
                    ->password()->same('password')->required(fn (Get $get): bool => $get('mode') === 'password')
                    ->visible(fn (Get $get): bool => $get('mode') === 'password'),
            ])->action(function (array $data): void {
                try {
                    $record = app(CompanyUserCreator::class)->add($data);
                } catch (ValidationException $exception) {
                    // Seat and company refusals have no visible field in this short form.
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    throw $exception;
                }
                Notification::make()->success()->title(__(CompanyUserCreator::LANG.($record instanceof Invitation ? '.invited' : '.created')))->send();
            });
    }
}
