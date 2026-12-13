<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceFollowUps;

/**
 * IZ-5 (invoice parity plan): "Stop reminders" / "Resume reminders" in the Reminders
 * menu. Automatic reminders skip a stopped invoice; Send reminder still works.
 */
class StopRemindersAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.stop-reminders';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $lang = InvoiceFollowUps::LANG;

        $this
            ->label(fn (Move $record): string => __(InvoiceFollowUps::remindersStopped($record) ? $lang.'.resume' : $lang.'.stop'))
            ->icon(fn (Move $record): string => InvoiceFollowUps::remindersStopped($record) ? 'heroicon-o-play' : 'heroicon-o-pause')
            ->color('gray')
            // The service checks again: a hidden button is not a guard.
            ->visible(fn (Move $record): bool => InvoiceFollowUps::mayChange(auth()->user(), $record))
            ->action(function (Move $record) use ($lang): void {
                $stop = ! InvoiceFollowUps::remindersStopped($record);
                app(InvoiceFollowUps::class)->stopReminders($record, $stop);

                Notification::make()->success()->title(__($stop ? $lang.'.stopped' : $lang.'.resumed'))->send();
            });
    }
}
