<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\TrackingLinks;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Support\WhatsAppShare;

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
                    // Opens WhatsApp with the fresh link ready; nothing is sent
                    // by DEKA (user, 2026-12-24). share() above already checked
                    // update on this shipment.
                    ->actions([
                        Action::make('whatsapp')
                            ->label(__($this->lang.'.whatsapp'))
                            ->icon('heroicon-o-chat-bubble-left-ellipsis')
                            ->url(static::whatsAppUrl($record, $url), shouldOpenInNewTab: true),
                    ])
                    ->send();
            });
    }

    /** The customer's number: the shipment's company or a shared contact, never a deleted one. */
    public static function whatsAppUrl(Shipment $shipment, string $url): string
    {
        $partner = Partner::withoutGlobalScopes()
            ->whereKey($shipment->customer_id)
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $shipment->company_id))
            ->first(['id', 'mobile', 'phone']);

        return WhatsAppShare::url(
            $partner?->mobile ?: $partner?->phone,
            __('logistics::tracking.actions.share.whatsapp-text', ['reference' => (string) $shipment->name, 'url' => $url]),
            WhatsAppShare::dialCodeFor($shipment->company_id),
        );
    }
}
