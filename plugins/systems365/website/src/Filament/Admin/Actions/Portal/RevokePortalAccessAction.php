<?php

namespace Systems365\Website\Filament\Admin\Actions\Portal;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Systems365\Partner\Models\Partner;
use Systems365\Website\Support\PortalAccess;

class RevokePortalAccessAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'website.partners.revoke-portal-access';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('website::filament/admin/portal-access.revoke.label'))
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('website::filament/admin/portal-access.revoke.modal.heading'))
            ->modalDescription(__('website::filament/admin/portal-access.revoke.modal.description'))
            // Portal access needs edit rights on the contact, not only the
            // module: a view-only user could grant or reset a customer's
            // portal login (upstream #1885, UF-046b).
            ->authorize('update')
            ->visible(fn (Partner $record): bool => PortalAccess::isAvailable() && PortalAccess::hasAccess($record))
            ->action(function (Partner $record): void {
                // Repeated here: a crafted Livewire call reaches the closure.
                abort_unless(auth()->user()?->can('update', $record), 403);

                PortalAccess::revoke($record);

                Notification::make()
                    ->success()
                    ->title(__('website::filament/admin/portal-access.revoke.notification.revoked.title'))
                    ->body(__('website::filament/admin/portal-access.revoke.notification.revoked.body'))
                    ->send();
            });
    }
}
