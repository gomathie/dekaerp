<?php

namespace Systems365\Security\Livewire;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Pages\Concerns\InteractsWithFormActions;
use Filament\Pages\SimplePage;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Systems365\Project\Filament\Pages\Dashboard;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Services\UserInvitationService;

class AcceptInvitation extends SimplePage
{
    use InteractsWithFormActions;
    use InteractsWithForms;

    protected string $view = 'security::livewire.accept-invitation';

    /**
     * Locked (upstream #1979, UF-045a): the signed link is checked only when
     * the page opens, and create() reads the invitation again by this id. An
     * unlocked id let anyone holding one valid link switch it to another
     * pending invitation and accept it, taking that person's account in their
     * company. A tampered update now answers 400 (bootstrap/app.php).
     */
    #[Locked]
    public int $invitation;

    private Invitation $invitationModel;

    public ?array $data = [];

    public function mount(): void
    {
        $this->invitationModel = Invitation::findOrFail($this->invitation);

        // Acceptance used to delete the row, so a used link was a 404. The row
        // now survives as a record, and without this an accepted, revoked or
        // expired link would show the form only to fail on submit.
        abort_unless($this->invitationModel->isPending(), 404);

        $this->form->fill([
            'email' => $this->invitationModel->email,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('security::livewire/accept-invitation.form.name.label'))
                    ->required()
                    ->maxLength(255)
                    ->autofocus(),
                TextInput::make('email')
                    ->label(__('security::livewire/accept-invitation.form.email.label'))
                    ->disabled(),
                TextInput::make('password')
                    ->label(__('security::livewire/accept-invitation.form.password.label'))
                    ->password()
                    ->required()
                    ->rule(Password::default())
                    ->same('passwordConfirmation')
                    ->validationAttribute(__('security::livewire/accept-invitation.form.password.validation_attribute')),
                TextInput::make('passwordConfirmation')
                    ->label(__('security::livewire/accept-invitation.form.password_confirmation.label'))
                    ->password()
                    ->required()
                    ->dehydrated(false),
            ])
            ->statePath('data');
    }

    public function create(): void
    {
        $this->invitationModel = Invitation::findOrFail($this->invitation);
        $state = $this->form->getState();

        $user = app(UserInvitationService::class)->accept(
            $this->invitationModel,
            $state['name'],
            $state['password'],
        );

        // The named web guard (plan 10 D7). The default guard can be Sanctum
        // here, which cannot log a person in. They stay signed in and go
        // straight to the dashboard.
        Auth::guard('web')->login($user);

        // A fresh session id once signed in: keeping the one the visitor
        // arrived with lets anyone who planted it share the new session
        // (session fixation).
        session()->regenerate();

        $this->redirect(Dashboard::getUrl());
    }

    /**
     * @return array<Action | ActionGroup>
     */
    public function getFormActions(): array
    {
        return [
            $this->getRegisterFormAction(),
        ];
    }

    public function getRegisterFormAction(): Action
    {
        return Action::make('register')
            ->label(__('security::livewire/accept-invitation.form.actions.register.label'))
            ->submit('create');
    }

    public function getHeading(): string
    {
        return 'Accept Invitation';
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public function getSubHeading(): string
    {
        return __('security::livewire/accept-invitation.header.sub-heading.accept-invitation');
    }
}
