<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Systems365\Account\Models\InvoiceFollowUp;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceFollowUps;

/**
 * IZ-5 (invoice parity plan): "Expected payment date" in the Reminders menu. Clearing
 * the date removes the promise.
 */
class ExpectedPaymentAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.expected-payment';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $lang = InvoiceFollowUps::LANG;

        $this
            ->label(__($lang.'.expected'))
            ->icon('heroicon-o-calendar-days')
            ->color('gray')
            ->modalHeading(__($lang.'.expected'))
            ->modalDescription(__($lang.'.expected-description'))
            ->visible(fn (Move $record): bool => InvoiceFollowUps::mayChange(auth()->user(), $record))
            ->fillForm(fn (Move $record): array => [
                'expected_payment_date' => InvoiceFollowUp::forMove($record)?->expected_payment_date?->toDateString(),
                'expected_payment_note' => InvoiceFollowUp::forMove($record)?->expected_payment_note,
            ])
            ->schema([
                DatePicker::make('expected_payment_date')
                    ->label(__($lang.'.fields.date'))
                    ->native(false),
                Textarea::make('expected_payment_note')
                    ->label(__($lang.'.fields.note'))
                    ->maxLength(InvoiceFollowUps::NOTE_MAX)
                    ->rows(2),
            ])
            ->action(function (Move $record, array $data) use ($lang): void {
                app(InvoiceFollowUps::class)->setExpectedPayment(
                    $record,
                    filled($data['expected_payment_date'] ?? null) ? Carbon::parse($data['expected_payment_date']) : null,
                    $data['expected_payment_note'] ?? null,
                );

                Notification::make()->success()->title(__($lang.'.saved'))->send();
            });
    }
}
