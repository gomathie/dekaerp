<?php

namespace Systems365\Logistics\Filament\Clusters\Finance\Resources\ExpenseResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Exceptions\ExpenseNotAttributable;
use Systems365\Logistics\Exceptions\ReceiptRequired;
use Systems365\Logistics\Filament\Clusters\Finance\Resources\ExpenseResource;
use Systems365\Logistics\Filament\Clusters\Finance\Resources\ExpenseResource\Actions\PostBillAction;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Services\ExpenseApproval;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewExpense extends ViewRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = ExpenseResource::class;

    protected static string $lang = 'logistics::filament/clusters/finance/resources/expense';

    protected function getHeaderActions(): array
    {
        return [
            static::stateAction('submitExpense', ExpenseState::DRAFT, 'update', 'heroicon-o-paper-airplane'),
            static::stateAction('approveExpense', ExpenseState::SUBMITTED, 'approve', 'heroicon-o-check-circle'),
            static::stateAction('rejectExpense', ExpenseState::SUBMITTED, 'approve', 'heroicon-o-x-circle'),
            PostBillAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ];
    }

    protected static function stateAction(string $name, ExpenseState $from, string $ability, string $icon): Action
    {
        return Action::make($name)
            ->label(__(static::$lang.'.actions.'.$name.'.label'))
            ->icon($icon)
            ->color($name === 'rejectExpense' ? 'danger' : 'primary')
            ->requiresConfirmation()
            ->modalHeading(__(static::$lang.'.actions.'.$name.'.heading'))
            ->visible(fn (Expense $record): bool => $record->state === $from
                && (Auth::user()?->can($ability, $record) ?? false))
            ->action(function (Expense $record) use ($name): void {
                $service = app(ExpenseApproval::class);

                try {
                    match ($name) {
                        'submitExpense'  => $service->submit($record),
                        'approveExpense' => $service->approve($record),
                        'rejectExpense'  => $service->reject($record),
                    };
                } catch (ReceiptRequired|ExpenseNotAttributable $e) {
                    // Expected, not exceptional: the category demands a receipt
                    // and this expense has none, or it is linked to nothing that
                    // could be billed. Both are ordinary: the exception message
                    // names what to fix, so it is the body.
                    Notification::make()
                        ->warning()
                        ->title(__(static::$lang.'.actions.cannot-proceed'))
                        ->body($e->getMessage())
                        ->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__(static::$lang.'.actions.'.$name.'.notification'))
                    ->send();
            });
    }
}
