<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Js;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceShareLinks;

/**
 * IZ-8 (invoice parity plan, Zoho's "Share Invoice Link"): make a link that opens this
 * invoice without signing in. The link is shown once, in the notification,
 * with a Copy button; it is not stored and cannot be shown again.
 */
class ShareLinkAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.share-link';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $lang = InvoiceShareLinks::LANG;

        $this
            ->label(__($lang.'.create'))
            ->icon('heroicon-o-link')
            ->color('gray')
            ->modalHeading(__($lang.'.heading'))
            ->modalDescription(__($lang.'.warning'))
            ->modalSubmitActionLabel(__($lang.'.generate'))
            // The service checks again: a hidden button is not a guard.
            ->visible(fn (Move $record): bool => InvoiceShareLinks::mayShare(auth()->user(), $record))
            ->fillForm(fn (): array => ['expires_on' => InvoiceShareLinks::defaultExpiry()->toDateString()])
            ->schema([
                DatePicker::make('expires_on')
                    ->label(__($lang.'.fields.expires-on'))
                    ->helperText(__($lang.'.fields.expires-on-help', ['days' => InvoiceShareLinks::MAX_DAYS]))
                    ->native(false)
                    ->required()
                    ->minDate(fn (): Carbon => today()->addDay())
                    ->maxDate(fn (): Carbon => today()->addDays(InvoiceShareLinks::MAX_DAYS)),
            ])
            ->action(function (Move $record, array $data) use ($lang): void {
                $url = app(InvoiceShareLinks::class)->issue($record, Carbon::parse($data['expires_on']));

                Notification::make()
                    ->success()
                    ->title(__($lang.'.created'))
                    ->body($url)
                    ->persistent()
                    ->actions([
                        Action::make('copy')
                            ->label(__($lang.'.copy'))
                            ->icon('heroicon-o-clipboard-document')
                            ->alpineClickHandler('window.navigator.clipboard.writeText('.Js::from($url).')'),
                    ])
                    ->send();
            });
    }
}
