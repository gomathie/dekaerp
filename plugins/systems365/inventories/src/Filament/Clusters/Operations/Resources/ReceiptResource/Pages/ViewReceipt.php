<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Filament\Clusters\Operations\Actions as OperationActions;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Exports\LotSerialTemplateExport;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Receipt;
use Systems365\Inventory\Services\LotSerialImporter;
use Systems365\Support\Filament\Concerns\HasRepeatableEntryColumnManager;
use Systems365\Support\Filament\ImportUpload;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewReceipt extends ViewRecord
{
    use HasRecordNavigationTabs, HasRepeatableEntryColumnManager;

    protected static string $resource = ReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->importLotSerialsAction(),
            ChatterAction::make()
                ->resource(static::$resource)
                ->activityPlans($this->getRecord()->activityPlans()),
            OperationActions\TodoAction::make(),
            OperationActions\ValidateAction::make(),
            OperationActions\CancelAction::make(),
            OperationActions\ReturnAction::make(),
            ActionGroup::make([
                OperationActions\Print\PickingOperationAction::make(),
                OperationActions\Print\DeliverySlipAction::make(),
                OperationActions\Print\PackageAction::make(),
                OperationActions\Print\LabelsAction::make(),
            ])
                ->label(__('inventories::filament/clusters/operations/resources/receipt/pages/edit-receipt.header-actions.print.label'))
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->button(),
            DeleteAction::make()
                ->hidden(fn () => $this->getRecord()->state == OperationState::DONE)
                ->action(function (DeleteAction $action, Receipt $record) {
                    try {
                        $record->delete();

                        $action->success();
                    } catch (QueryException $e) {
                        Notification::make()
                            ->danger()
                            ->title(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.delete.notification.error.title'))
                            ->body(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.delete.notification.error.body'))
                            ->send();

                        $action->failure();
                    }
                })
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.delete.notification.success.title'))
                        ->body(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.delete.notification.success.body')),
                ),
            OperationActions\NextTransferAction::make(),
        ];
    }

    protected function importLotSerialsAction(): Action
    {
        $record = $this->getRecord();

        return Action::make('importLotSerials')
            ->label(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.label'))
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->visible(fn (): bool => ! in_array($record->state, [OperationState::DONE, OperationState::CANCELED], true)
                && auth()->user()?->can('update', $record))
            ->modalHeading(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.heading'))
            ->modalDescription(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.description', ['max' => LotSerialImporter::MAX_ROWS]))
            ->modalSubmitActionLabel(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.submit'))
            ->schema([
                Select::make('move_id')
                    ->label(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.line'))
                    ->options(fn (): array => $record->moves()
                        ->with('product')
                        ->whereHas('product', fn ($query) => $query->whereIn('tracking', [ProductTracking::LOT, ProductTracking::SERIAL]))
                        ->get()
                        ->mapWithKeys(fn (Move $move): array => [$move->getKey() => $move->name.' — '.$move->product->tracking->getLabel()])
                        ->all())
                    ->required(),
                Textarea::make('paste')
                    ->label(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.paste'))
                    ->rows(8)
                    ->helperText(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.paste-help')),
                FileUpload::make('file')
                    ->label(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.file'))
                    ->storeFiles(false)
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                        'text/csv',
                        'text/plain',
                        'application/csv',
                    ])
                    ->rules(['file', 'mimes:xlsx,xls,csv,txt', 'max:2048'])
                    ->maxSize(2048),
            ])
            ->registerModalActions([
                Action::make('downloadLotSerialCsv')
                    ->label(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.template-csv'))
                    ->link()
                    ->action(fn () => Excel::download(new LotSerialTemplateExport, 'deka-lot-serial-template.csv', ExcelFormat::CSV)),
                Action::make('downloadLotSerialExcel')
                    ->label(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.template-excel'))
                    ->link()
                    ->action(fn () => Excel::download(new LotSerialTemplateExport, 'deka-lot-serial-template.xlsx', ExcelFormat::XLSX)),
            ])
            ->extraModalFooterActions(fn (Action $action): array => [
                $action->getModalAction('downloadLotSerialCsv'),
                $action->getModalAction('downloadLotSerialExcel'),
            ])
            ->action(function (array $data): void {
                $file = $data['file'] ?? null;
                $uploadedFile = is_array($file) ? reset($file) : $file;
                $resolved = $file ? ImportUpload::resolve($file, 'lot-serial-import-') : null;

                if ($file && $resolved === null) {
                    if ($uploadedFile instanceof TemporaryUploadedFile) {
                        $uploadedFile->delete();
                    }

                    throw ValidationException::withMessages(['file' => __('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.unreadable')]);
                }

                [$path, , $temporaryCopy] = $resolved ?? [null, null, false];

                try {
                    $result = app(LotSerialImporter::class)->import(
                        $this->getRecord(),
                        (int) $data['move_id'],
                        filled($data['paste'] ?? null) ? $data['paste'] : null,
                        $path,
                    );
                } finally {
                    if ($temporaryCopy && is_string($path)) {
                        @unlink($path);
                    }

                    if ($uploadedFile instanceof TemporaryUploadedFile) {
                        $uploadedFile->delete();
                    }
                }

                $body = __('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.success', [
                    'count'    => $result['imported'],
                    'line'     => $result['line'],
                    'quantity' => $result['quantity'],
                    'unit'     => $result['unit'],
                ]);

                if ($result['over'] > 0) {
                    $body .= "\n".__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.over', [
                        'over'    => $result['over'],
                        'planned' => $result['planned'],
                        'unit'    => $result['unit'],
                    ]);
                }

                Notification::make()
                    ->title(__('inventories::filament/clusters/operations/resources/receipt/pages/view-receipt.header-actions.import.title'))
                    ->body($body)
                    ->color($result['over'] > 0 ? 'warning' : 'success')
                    ->persistent($result['over'] > 0)
                    ->send();
            });
    }

    public function updateForm(): void
    {
        $this->fillForm();
    }
}
