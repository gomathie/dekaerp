<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\BooleanConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\DateConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\NumberConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\RelationshipConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\RelationshipConstraint\Operators\IsRelatedToOperator;
use Filament\Tables\Filters\QueryBuilder\Constraints\TextConstraint;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Events\InvoicesDeletedFromScreen;
use Systems365\Account\Filament\Exports\InvoiceExporter;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\PreviewAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices;
use Systems365\Account\Filament\Resources\InvoiceResource\Support\InvoiceSchemaRegistry;
use Systems365\Account\Services\InvoiceReminders;
use Systems365\Account\Services\MoveWorkflow;
use Systems365\Chatter\Filament\Actions\ActivityTableAction;
use Systems365\Support\Support\CompanyCurrencyEquivalent;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Posted invoice history is now selectable; bound model loading before the service runs.
            ->maxSelectableRecords(InvoiceReminders::MAX_BULK)
            ->reorderableColumns()
            ->columns(InvoiceResource::mergeCustomTableColumns([
                // Number with its date under it, as on the reference lists TRACE365
                // shared (2026-11-23, plan #9 R-9).
                TextColumn::make('name')
                    ->placeholder('-')
                    ->label(__('accounts::filament/resources/invoice.table.columns.number'))
                    ->weight('semibold')
                    ->description(fn ($record): ?string => $record->invoice_date?->translatedFormat('d M Y'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('state')
                    ->placeholder('-')
                    ->label(__('accounts::filament/resources/invoice.table.columns.state'))
                    ->visibleFrom('sm')
                    ->sortable()
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('creator.name')
                    ->placeholder('-')
                    ->label(__('accounts::filament/resources/invoice.table.columns.created-by'))
                    ->visibleFrom('lg')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('invoice_partner_display_name')
                    ->label(__('accounts::filament/resources/invoice.table.columns.customer'))
                    // The company a contact works for, under their name (plan #9 R-9).
                    ->description(fn ($record): ?string => $record->partner?->parent?->name)
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                // Shown under the number now; still available as its own column.
                TextColumn::make('invoice_date')
                    ->date()
                    ->placeholder('-')
                    ->label(__('accounts::filament/resources/invoice.table.columns.invoice-date'))
                    ->visibleFrom('md')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invoice_date_due')
                    ->state(function ($record) {
                        if ($record->payment_state == PaymentState::PAID) {
                            return null;
                        }

                        if (! $record->invoice_date_due) {
                            return '-';
                        }

                        if ($record->invoice_date_due->isToday()) {
                            return 'Today';
                        }

                        return $record->invoice_date_due->diffForHumans();
                    })
                    ->color(function ($record) {
                        if ($record->payment_state == PaymentState::PAID) {
                            return null;
                        }

                        if (! $record->invoice_date_due) {
                            return null;
                        }

                        if ($record->invoice_date_due->isToday()) {
                            return 'warning';
                        }

                        if ($record->invoice_date_due->isPast()) {
                            return 'danger';
                        }

                        return null;
                    })
                    ->placeholder('-')
                    ->label(__('accounts::filament/resources/invoice.table.columns.due-date'))
                    ->visibleFrom('sm')
                    ->sortable(),
                TextColumn::make('amount_untaxed_in_currency_signed')
                    ->label(__('accounts::filament/resources/invoice.table.columns.tax-excluded'))
                    ->visibleFrom('lg')
                    ->searchable()
                    ->placeholder('-')
                    ->sortable()
                    ->money(fn ($record) => $record->currency?->name)
                    ->summarize(Sum::make()->label(__('accounts::filament/resources/invoice.table.total')))
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('amount_tax_signed')
                    ->label(__('accounts::filament/resources/invoice.table.columns.tax'))
                    ->visibleFrom('lg')
                    ->searchable()
                    ->placeholder('-')
                    ->sortable()
                    ->money(fn ($record) => $record->currency?->name)
                    ->summarize(Sum::make()->label(__('accounts::filament/resources/invoice.table.total')))
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('amount_total_in_currency_signed')
                    ->label(__('accounts::filament/resources/invoice.table.columns.total'))
                    ->searchable()
                    ->placeholder('-')
                    ->sortable()
                    ->summarize(Sum::make()->label(__('accounts::filament/resources/invoice.table.total')))
                    ->money(fn ($record) => $record->currency?->name)
                    // A foreign-currency invoice shows its company-currency value
                    // under it (TRACE365, 2026-11-23).
                    ->description(fn ($record): ?string => CompanyCurrencyEquivalent::short((float) $record->amount_total_signed, $record->currency_id, $record->company))
                    ->toggleable(isToggledHiddenByDefault: false),
                // Paid in green and due in red, each in the invoice's own currency
                // (TRACE365, 2026-11-23, plan #9 R-9).
                TextColumn::make('amount_paid')
                    ->label(__('accounts::filament/resources/invoice.table.columns.amount-paid'))
                    ->visibleFrom('lg')
                    ->state(fn ($record): float => max(0, (float) $record->amount_total - (float) $record->amount_residual))
                    ->formatStateUsing(fn ($state, $record): string => (float) $state > 0 ? money((float) $state, $record->currency?->name) : '-')
                    ->color(fn ($state): ?string => (float) $state > 0 ? 'success' : null)
                    ->toggleable(isToggledHiddenByDefault: false),
                // The stored column is in company currency; the figure shown is the
                // document-currency residual. It printed the company-currency amount
                // with the invoice's currency sign, so a USD invoice in a cedi
                // company showed cedis as dollars.
                TextColumn::make('amount_residual_signed')
                    ->label(__('accounts::filament/resources/invoice.table.columns.amount-due'))
                    ->visibleFrom('md')
                    ->searchable()
                    ->placeholder('-')
                    ->sortable()
                    ->summarize(Sum::make()->label(__('accounts::filament/resources/invoice.table.summarizers.total')))
                    ->state(fn ($record): float => (float) $record->amount_residual)
                    ->money(fn ($record) => $record->currency?->name)
                    ->color(fn ($state): ?string => (float) $state > 0 ? 'danger' : null)
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('payment_state')
                    ->label(__('Payment State'))
                    ->placeholder('-')
                    ->color(fn (PaymentState $state) => $state->getColor())
                    ->icon(fn (PaymentState $state) => $state->getIcon())
                    ->formatStateUsing(fn (PaymentState $state) => $state->getLabel())
                    ->badge()
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
                IconColumn::make('checked')
                    ->boolean()
                    ->placeholder('-')
                    ->label(__('accounts::filament/resources/invoice.table.columns.checked'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('date')
                    ->date()
                    ->placeholder('-')
                    ->label(__('accounts::filament/resources/invoice.table.columns.accounting-date'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invoice_origin')
                    ->placeholder('-')
                    ->label(__('accounts::filament/resources/invoice.table.columns.source-document'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reference')
                    ->label(__('accounts::filament/resources/invoice.table.columns.reference'))
                    ->searchable()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invoiceUser.name')
                    ->label(__('accounts::filament/resources/invoice.table.columns.sales-person'))
                    ->searchable()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('currency.name')
                    ->label(__('accounts::filament/resources/invoice.table.columns.invoice-currency'))
                    ->searchable()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ]))
            // Newest first as the table default, not as orderByDesc in getEloquentQuery():
            // that ran before any column sort, so clicking a header did nothing (upstream #1671).
            ->defaultSort('id', 'desc')
            ->groups([
                Tables\Grouping\Group::make('name')
                    ->label(__('accounts::filament/resources/invoice.table.groups.name'))
                    ->collapsible(),
                Tables\Grouping\Group::make('invoice_partner_display_name')
                    ->label(__('accounts::filament/resources/invoice.table.groups.invoice-partner-display-name'))
                    ->collapsible(),
                Tables\Grouping\Group::make('invoice_date')
                    ->label(__('accounts::filament/resources/invoice.table.groups.invoice-date'))
                    ->collapsible(),
                Tables\Grouping\Group::make('checked')
                    ->label(__('accounts::filament/resources/invoice.table.groups.checked'))
                    ->collapsible(),
                Tables\Grouping\Group::make('date')
                    ->date()
                    ->label(__('accounts::filament/resources/invoice.table.groups.date'))
                    ->collapsible(),
                Tables\Grouping\Group::make('invoice_date_due')
                    ->date()
                    ->label(__('accounts::filament/resources/invoice.table.groups.invoice-due-date'))
                    ->collapsible(),
                Tables\Grouping\Group::make('invoice_origin')
                    ->label(__('accounts::filament/resources/invoice.table.groups.invoice-origin'))
                    ->collapsible(),
                Tables\Grouping\Group::make('invoiceUser.name')
                    ->date()
                    ->label(__('accounts::filament/resources/invoice.table.groups.sales-person'))
                    ->collapsible(),
                Tables\Grouping\Group::make('currency.name')
                    ->label(__('accounts::filament/resources/invoice.table.groups.currency'))
                    ->collapsible(),
                Tables\Grouping\Group::make('created_at')
                    ->label(__('accounts::filament/resources/invoice.table.groups.created-at'))
                    ->date()
                    ->collapsible(),
                Tables\Grouping\Group::make('updated_at')
                    ->label(__('accounts::filament/resources/invoice.table.groups.updated-at'))
                    ->date()
                    ->collapsible(),
            ])
            ->filtersFormColumns(2)
            ->filters(InvoiceResource::mergeCustomTableFilters([
                QueryBuilder::make()
                    ->constraintPickerColumns(2)
                    ->constraints([
                        TextConstraint::make('name')
                            ->label(__('accounts::filament/resources/invoice.table.filters.number')),
                        TextConstraint::make('invoice_origin')
                            ->label(__('accounts::filament/resources/invoice.table.filters.invoice-origin')),
                        TextConstraint::make('reference')
                            ->label(__('accounts::filament/resources/invoice.table.filters.reference')),
                        TextConstraint::make('invoice_partner_display_name')
                            ->label(__('accounts::filament/resources/invoice.table.filters.invoice-partner-display-name')),
                        TextConstraint::make('payment_reference')
                            ->label(__('accounts::filament/resources/invoice.table.filters.payment-reference')),
                        TextConstraint::make('narration')
                            ->label(__('accounts::filament/resources/invoice.table.filters.narration')),
                        RelationshipConstraint::make('partner')
                            ->label(__('accounts::filament/resources/invoice.table.filters.partner'))
                            ->multiple()
                            ->selectable(
                                IsRelatedToOperator::make()
                                    ->titleAttribute('name')
                                    ->searchable()
                                    ->multiple()
                                    ->preload(),
                            ),
                        RelationshipConstraint::make('journal')
                            ->label(__('accounts::filament/resources/invoice.table.filters.journal'))
                            ->multiple()
                            ->selectable(
                                IsRelatedToOperator::make()
                                    ->titleAttribute('name')
                                    ->searchable()
                                    ->multiple()
                                    ->preload(),
                            ),
                        RelationshipConstraint::make('fiscalPosition')
                            ->label(__('accounts::filament/resources/invoice.table.filters.fiscal-position'))
                            ->multiple()
                            ->selectable(
                                IsRelatedToOperator::make()
                                    ->titleAttribute('name')
                                    ->searchable()
                                    ->multiple()
                                    ->preload(),
                            ),
                        RelationshipConstraint::make('currency')
                            ->label(__('accounts::filament/resources/invoice.table.filters.currency'))
                            ->multiple()
                            ->selectable(
                                IsRelatedToOperator::make()
                                    ->titleAttribute('name')
                                    ->searchable()
                                    ->multiple()
                                    ->preload(),
                            ),
                        RelationshipConstraint::make('company')
                            ->label(__('accounts::filament/resources/invoice.table.filters.company'))
                            ->multiple()
                            ->selectable(
                                IsRelatedToOperator::make()
                                    ->titleAttribute('name')
                                    ->searchable()
                                    ->multiple()
                                    ->preload(),
                            ),
                        DateConstraint::make('date')
                            ->label(__('accounts::filament/resources/invoice.table.filters.date')),
                        DateConstraint::make('invoice_date')
                            ->label(__('accounts::filament/resources/invoice.table.filters.invoice-date')),
                        DateConstraint::make('invoice_date_due')
                            ->label(__('accounts::filament/resources/invoice.table.filters.invoice-due-date')),
                        DateConstraint::make('delivery_date')
                            ->label(__('accounts::filament/resources/invoice.table.filters.delivery-date')),
                        NumberConstraint::make('amount_untaxed')
                            ->label(__('accounts::filament/resources/invoice.table.filters.amount-untaxed')),
                        NumberConstraint::make('amount_tax')
                            ->label(__('accounts::filament/resources/invoice.table.filters.amount-tax')),
                        NumberConstraint::make('amount_total')
                            ->label(__('accounts::filament/resources/invoice.table.filters.amount-total')),
                        NumberConstraint::make('amount_residual')
                            ->label(__('accounts::filament/resources/invoice.table.filters.amount-residual')),
                        BooleanConstraint::make('checked')
                            ->label(__('accounts::filament/resources/invoice.table.filters.checked')),
                        BooleanConstraint::make('posted_before')
                            ->label(__('accounts::filament/resources/invoice.table.filters.posted-before')),
                        BooleanConstraint::make('is_move_sent')
                            ->label(__('accounts::filament/resources/invoice.table.filters.is-move-sent')),
                        DateConstraint::make('created_at')
                            ->label(__('accounts::filament/resources/invoice.table.filters.created-at')),
                        DateConstraint::make('updated_at')
                            ->label(__('accounts::filament/resources/invoice.table.filters.updated-at')),
                    ]),
            ]))
            ->recordActions([
                ActivityTableAction::make(),
                ActionGroup::make([
                    // Zoho-style quick look (user, 2026-11-30): the printed
                    // document beside the list, without leaving it. The
                    // row has no page check behind it, so it asks the
                    // record's own view permission.
                    PreviewAction::make('quick-look')
                        ->label(__('accounts::filament/resources/invoice.table.actions.quick-look'))
                        ->icon('heroicon-o-eye')
                        ->slideOver()
                        ->authorize('view'),
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()
                        ->hidden(fn (Model $record): bool => $record->state == MoveState::POSTED)
                        // A plugin's questions before the delete (Sales: also
                        // cancel the order?), answers handed back after it.
                        ->schema(fn (Model $record): array => InvoiceSchemaRegistry::renderForm('delete', [$record]))
                        ->after(fn (Model $record, array $data) => InvoicesDeletedFromScreen::dispatch([$record->getKey()], $data))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title(__('accounts::filament/resources/invoice.table.actions.delete.notification.title'))
                                ->body(__('accounts::filament/resources/invoice.table.actions.delete.notification.body'))
                        ),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('sendReminders')
                        ->label(__(InvoiceReminders::LANG.'.title'))
                        ->icon('heroicon-o-bell-alert')
                        ->requiresConfirmation()
                        ->modalDescription(__(InvoiceReminders::LANG.'.bulk-description'))
                        ->visible(fn ($livewire): bool => $livewire instanceof ListInvoices && $livewire->recordsCustomerInvoices()
                            && InvoiceReminders::maySend(auth()->user(), (int) current_company_id()))
                        ->deselectRecordsAfterCompletion()
                        ->action(function (BulkAction $action, Collection $records): void {
                            try {
                                $counts = app(InvoiceReminders::class)->queueBatch($records);
                            } catch (ValidationException $exception) {
                                // A bulk dialog has no records field on which to display this error.
                                Notification::make()->danger()->title($exception->getMessage())->send();
                                $action->halt();

                                return;
                            }
                            $notification = Notification::make()->title(__(InvoiceReminders::LANG.'.bulk-result', $counts));
                            $counts['queued'] ? $notification->success() : $notification->warning();
                            $notification->send();
                        }),
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, Collection $records): void {
                            // Reminders make posted rows selectable; that must never make them deletable.
                            if ($records->contains(fn (Model $record): bool => $record->state === MoveState::POSTED || ! InvoiceResource::can('delete', $record))) {
                                Notification::make()->danger()->title(__(InvoiceReminders::LANG.'.delete-refused'))->send();
                                $action->halt();
                            }
                        })
                        ->schema(fn (Collection $records): array => InvoiceSchemaRegistry::renderForm('delete', $records))
                        ->after(fn (Collection $records, array $data) => InvoicesDeletedFromScreen::dispatch($records->modelKeys(), $data))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title(__('accounts::filament/resources/invoice.table.bulk-actions.delete.notification.title'))
                                ->body(__('accounts::filament/resources/invoice.table.bulk-actions.delete.notification.body'))
                        ),
                ]),
                ExportAction::make()
                    ->label(__('accounts::filament/resources/invoice.table.toolbar-actions.export.label'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->exporter(InvoiceExporter::class),
            ])
            ->checkIfRecordIsSelectableUsing(
                fn (Model $record): bool => (InvoiceResource::can('delete', $record) && $record->state !== MoveState::POSTED)
                    || (InvoiceReminders::maySend(auth()->user(), (int) $record->company_id) && app(MoveWorkflow::class)->canSendReminder($record)),
            )
            ->modifyQueryUsing(function (Builder $query) {
                $query->with('currency', 'company.currency', 'partner.parent');
            });
    }
}
