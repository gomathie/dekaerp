<?php

namespace Systems365\Account\Filament\Resources\BillResource\Pages;

use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\BillResource;
use Systems365\Account\Models\Journal;
use Systems365\Account\Services\QuickPayment;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;
use Systems365\Support\Filament\Concerns\HasRepeaterColumnManager;
use Throwable;

class CreateBill extends CreateRecord
{
    use HandlesCrossCompanyException;

    protected ?bool $hasDatabaseTransactions = true;

    use HasRepeaterColumnManager;

    protected static string $resource = BillResource::class;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('accounts::filament/resources/bill/pages/create-bill.notification.title'))
            ->body(__('accounts::filament/resources/bill/pages/create-bill.notification.body'));
    }

    public function mount(): void
    {
        parent::mount();

        $journal = Journal::where('type', JournalType::PURCHASE)
            ->where('company_id', current_company_id())
            ->first();

        $this->data['move_type'] ??= MoveType::IN_INVOICE->value;

        $this->data['journal_id'] = $journal?->id;

        $this->form->fill($this->data);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['move_type'] ??= MoveType::IN_INVOICE;

        $data['date'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        AccountFacade::computeAccountMove($this->getRecord());

        if (! empty($this->data['paid_now'])) {
            // The bill screen must not turn a forged document type into a posted customer payment.
            if ($this->getRecord()->move_type !== MoveType::IN_INVOICE) {
                throw ValidationException::withMessages(['data.paid_now' => __('accounts::filament/resources/bill/actions/paid-now.draft-required')]);
            }
            try {
                app(QuickPayment::class)->confirmAndPay($this->getRecord()->refresh(), (int) ($this->data['paid_journal_id'] ?? 0));
            } catch (ValidationException $exception) {
                // Service errors need the form state path, and a notification if permissions hid the field.
                Notification::make()->danger()->title($exception->getMessage())->send();
                $messages = [];
                foreach ($exception->errors() as $field => $errors) {
                    $messages['data.'.$field] = $errors;
                }
                throw ValidationException::withMessages($messages);
            } catch (QueryException $exception) {
                throw $exception;
            } catch (Throwable $exception) {
                // Match invoice creation: a refused confirmation rolls back the whole create.
                Notification::make()->warning()
                    ->title(__('accounts::filament/resources/invoice/actions/confirm-action.notification.error.title'))
                    ->body($exception->getMessage())->persistent()->send();
                $this->halt(shouldRollbackDatabaseTransaction: true);
            }
        }
    }
}
