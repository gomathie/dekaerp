<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceReminders;
use Systems365\Account\Services\InvoiceShareLinks;

/**
 * IZ-8 (invoice parity plan): "Disable all links" turns off every working share link of
 * this invoice at once. Shown only while one still works, and also on a
 * cancelled or reset invoice, which is when someone wants old links gone.
 */
class DisableShareLinksAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.disable-share-links';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $lang = InvoiceShareLinks::LANG;

        $this
            ->label(__($lang.'.disable'))
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__($lang.'.disable'))
            ->modalDescription(fn (Move $record): string => __($lang.'.disable-description', [
                'count' => app(InvoiceShareLinks::class)->liveCount($record),
            ]))
            ->visible(fn (Move $record): bool => $record->move_type === MoveType::OUT_INVOICE
                && InvoiceReminders::maySend(auth()->user(), (int) $record->company_id)
                && app(InvoiceShareLinks::class)->liveCount($record) > 0)
            ->action(function (Move $record) use ($lang): void {
                $count = app(InvoiceShareLinks::class)->revokeAll($record);

                Notification::make()->success()->title(__($lang.'.disabled', ['count' => $count]))->send();
            });
    }
}
