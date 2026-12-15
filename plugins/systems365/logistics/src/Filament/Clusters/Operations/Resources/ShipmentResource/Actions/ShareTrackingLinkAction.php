<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\TrackingLinks;

/**
 * WP-16: a tracking link for staff to send the customer themselves
 * (WhatsApp, a call). Shown once and never stored: only the hash is kept.
 * The rules are in TrackingLinks.
 */
class ShareTrackingLinkAction extends Action
{
    protected string $lang = 'logistics::tracking.actions.share';

    public static function getDefaultName(): ?string
    {
        return 'shareTrackingLink';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__($this->lang.'.label'))
            ->icon('heroicon-o-map')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__($this->lang.'.heading'))
            ->modalDescription(__($this->lang.'.description', ['days' => (int) config('logistics.tracking.days', 30)]))
            ->visible(fn (Shipment $record): bool => TrackingLinks::mayShare(Auth::user(), $record))
            ->action(function (Shipment $record): void {
                $url = app(TrackingLinks::class)->share($record);

                Notification::make()
                    ->success()
                    ->title(__($this->lang.'.notification'))
                    ->body(e($url))
                    ->persistent()
                    ->send();
            });
    }
}
