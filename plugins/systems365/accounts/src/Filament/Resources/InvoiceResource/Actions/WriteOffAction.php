<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceWriteOff;
use Systems365\Account\Services\QuickPayment;

/**
 * IZ-6 (invoice parity plan): "Write off" in the invoice's More menu. Closes the
 * balance due against the company's write-off account, with a reason. The amount shown
 * is for information; the service reads it again under a lock.
 */
class WriteOffAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.write-off';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $lang = InvoiceWriteOff::LANG;

        $this
            ->label(__($lang.'.label'))
            ->icon('heroicon-o-scissors')
            ->color('danger')
            ->modalHeading(__($lang.'.heading'))
            // The account is the company's own choice (IZ-D3), shown here and
            // never picked in the dialog.
            ->modalDescription(function (Move $record) use ($lang): string {
                $companyId = (int) $record->company_id;
                $accountId = InvoiceWriteOff::accountIdFor($companyId);

                if ($accountId === null) {
                    return __($lang.'.no-account');
                }

                return __($lang.'.description', [
                    'amount'  => money((float) $record->amount_residual, $record->currency?->name),
                    'account' => QuickPayment::expenseAccounts($companyId)[$accountId],
                ]);
            })
            // The service checks again: a hidden button is not a guard.
            ->visible(fn (Move $record): bool => InvoiceWriteOff::mayWriteOff($record))
            ->schema([
                DatePicker::make('date')
                    ->label(__($lang.'.fields.date'))
                    ->default(today())
                    ->native(false)
                    ->required(),
                // Not required() here: a blank reason gets the service's
                // own message, which says why one is needed.
                Textarea::make('reason')
                    ->label(__($lang.'.fields.reason'))
                    ->maxLength(InvoiceWriteOff::REASON_MAX)
                    ->rows(2),
            ])
            ->action(function (Move $record, array $data, Action $action) use ($lang): void {
                try {
                    app(InvoiceWriteOff::class)->writeOff(
                        $record,
                        (string) ($data['reason'] ?? ''),
                        filled($data['date'] ?? null) ? (string) $data['date'] : null,
                    );
                } catch (ValidationException $exception) {
                    // Several refusals are about the invoice, not a field,
                    // and would not show under any input.
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    $action->halt();
                }

                Notification::make()->success()->title(__($lang.'.done'))->send();
            });
    }
}
