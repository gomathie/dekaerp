<?php

namespace Systems365\Website\Filament\Admin\Actions\Portal;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Systems365\Partner\Models\Partner;
use Systems365\Website\Support\PortalAccess;

class ChangePortalPasswordAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'website.partners.change-portal-password';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('website::filament/admin/portal-access.change-password.label'))
            ->icon('heroicon-o-lock-closed')
            ->modalHeading(__('website::filament/admin/portal-access.change-password.modal.heading'))
            ->modalDescription(fn (Partner $record): string => __('website::filament/admin/portal-access.change-password.modal.description', ['email' => $record->email]))
            ->schema([
                TextInput::make('password')
                    ->label(__('website::filament/admin/portal-access.change-password.form.password.label'))
                    ->password()
                    ->revealable()
                    ->required()
                    ->rule(Password::default())
                    ->same('passwordConfirmation'),
                TextInput::make('passwordConfirmation')
                    ->label(__('website::filament/admin/portal-access.change-password.form.password-confirmation.label'))
                    ->password()
                    ->revealable()
                    ->required()
                    ->dehydrated(false),
            ])
            // Portal access needs edit rights on the contact, not only the
            // module: a view-only user could grant or reset a customer's
            // portal login (upstream #1885, UF-046b).
            ->authorize('update')
            ->visible(fn (Partner $record): bool => PortalAccess::isAvailable() && PortalAccess::hasAccess($record))
            ->action(function (array $data, Partner $record): void {
                // Repeated here: a crafted Livewire call reaches the closure.
                abort_unless(auth()->user()?->can('update', $record), 403);

                PortalAccess::deleteResetTokens($record);

                $record->forceFill(['password' => Hash::make($data['password'])])->save();

                Notification::make()
                    ->success()
                    ->title(__('website::filament/admin/portal-access.change-password.notification.changed.title'))
                    ->body(__('website::filament/admin/portal-access.change-password.notification.changed.body'))
                    ->send();
            });
    }
}
