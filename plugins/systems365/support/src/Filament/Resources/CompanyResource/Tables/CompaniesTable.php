<?php

namespace Systems365\Support\Filament\Resources\CompanyResource\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Systems365\Support\Enums\CompanyStatus;
use Systems365\Support\Filament\Resources\CompanyResource;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\CompanyStorage;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['country', 'currency', 'partner']))
            ->reorderableColumns()
            ->columns(CompanyResource::mergeCustomTableColumns([
                ImageColumn::make('partner.avatar')
                    // Each logo from its own company's folder (2026-12-26): the
                    // disk URL used the active company's prefix, so staff saw
                    // every other company's logo broken.
                    ->getStateUsing(fn (Company $record): ?string => filled($record->partner?->avatar)
                        ? CompanyStorage::url($record->getKey(), (string) $record->partner->avatar)
                        : null)
                    ->circular()
                    ->imageSize(50)
                    ->label(__('support::filament/resources/company.table.columns.logo')),
                // Country and currency under the name, and the plugins'
                // columns (account, plan, users, modules) right after it
                // (user-approved list design, 2026-12-10). Email, currency,
                // branches and status stay available from the column picker.
                TextColumn::make('name')
                    ->label(__('support::filament/resources/company.table.columns.company-name'))
                    ->description(fn (Company $record): ?string => collect([$record->country?->name, $record->currency?->code])->filter()->implode(' · ') ?: $record->email)
                    ->searchable()
                    ->sortable(),
                ...CompanySchemaRegistry::renderTable('columns'),
                TextColumn::make('branches.name')
                    ->label(__('support::filament/resources/company.table.columns.branches'))
                    ->placeholder('-')
                    ->badge()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->label(__('support::filament/resources/company.table.columns.email'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('city')
                    ->label(__('support::filament/resources/company.table.columns.city'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('country.name')
                    ->label(__('support::filament/resources/company.table.columns.country'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('currency.full_name')
                    ->label(__('support::filament/resources/company.table.columns.currency'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->sortable()
                    ->label(__('support::filament/resources/company.table.columns.status'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('creator.name')
                    ->label(__('support::filament/resources/company.table.columns.created-by'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('support::filament/resources/company.table.columns.created-at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('support::filament/resources/company.table.columns.updated-at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ]))
            ->groups([
                Tables\Grouping\Group::make('name')
                    ->label(__('support::filament/resources/company.table.groups.company-name'))
                    ->collapsible(),
                Tables\Grouping\Group::make('city')
                    ->label(__('support::filament/resources/company.table.groups.city'))
                    ->collapsible(),
                Tables\Grouping\Group::make('country.name')
                    ->label(__('support::filament/resources/company.table.groups.country'))
                    ->collapsible(),
                Tables\Grouping\Group::make('state.name')
                    ->label(__('support::filament/resources/company.table.groups.state'))
                    ->collapsible(),
                Tables\Grouping\Group::make('email')
                    ->label(__('support::filament/resources/company.table.groups.email'))
                    ->collapsible(),
                Tables\Grouping\Group::make('phone')
                    ->label(__('support::filament/resources/company.table.groups.phone'))
                    ->collapsible(),
                Tables\Grouping\Group::make('currency_id')
                    ->label(__('support::filament/resources/company.table.groups.currency'))
                    ->collapsible(),
                Tables\Grouping\Group::make('creator.name')
                    ->label(__('support::filament/resources/company.table.groups.created-by'))
                    ->collapsible(),
                Tables\Grouping\Group::make('created_at')
                    ->label(__('support::filament/resources/company.table.groups.created-at'))
                    ->collapsible(),
                Tables\Grouping\Group::make('updated_at')
                    ->label(__('support::filament/resources/company.table.groups.updated-at'))
                    ->date()
                    ->collapsible(),
            ])
            ->filters(CompanyResource::mergeCustomTableFilters([
                SelectFilter::make('is_active')
                    ->label(__('support::filament/resources/company.table.filters.status'))
                    ->options(CompanyStatus::class),
                SelectFilter::make('country_id')
                    ->label(__('support::filament/resources/company.table.filters.country'))
                    ->multiple()
                    ->relationship(name: 'country', titleAttribute: 'name'),
            ]))
            ->filtersFormColumns(2)
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make()
                        ->visible(fn ($record, $livewire = null) => ! $record->trashed() && ! CompanyResource::isArchivedTab($livewire))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title((__('support::filament/resources/company.table.actions.edit.notification.title')))
                                ->body(__('support::filament/resources/company.table.actions.edit.notification.body')),
                        ),
                    DeleteAction::make()
                        ->visible(fn ($record, $livewire = null) => ! $record->trashed() && ! CompanyResource::isArchivedTab($livewire))
                        ->before(fn ($record, $action) => CompanyResource::cancelIfDefaultCompany($record->id, $action))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title((__('support::filament/resources/company.table.actions.delete.notification.title')))
                                ->body(__('support::filament/resources/company.table.actions.delete.notification.body')),
                        ),
                    RestoreAction::make()
                        ->visible(fn ($record, $livewire = null) => $record->trashed() && CompanyResource::isArchivedTab($livewire))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title((__('support::filament/resources/company.table.actions.restore.notification.title')))
                                ->body(__('support::filament/resources/company.table.actions.restore.notification.body')),
                        ),
                    ForceDeleteAction::make()
                        ->visible(fn ($record, $livewire = null) => $record->trashed() && CompanyResource::isArchivedTab($livewire))
                        ->before(fn ($record, $action) => CompanyResource::cancelIfDefaultCompany($record->id, $action))
                        ->action(function (ForceDeleteAction $action, Company $record) {
                            try {
                                $record->forceDelete();
                            } catch (QueryException $e) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('support::filament/resources/company.table.actions.force-delete.notification.error.title'))
                                    ->body(__('support::filament/resources/company.table.actions.force-delete.notification.error.body'))
                                    ->send();

                                $action->cancel();
                            }
                        })
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title((__('support::filament/resources/company.table.actions.force-delete.notification.success.title')))
                                ->body(__('support::filament/resources/company.table.actions.force-delete.notification.success.body')),
                        ),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn ($livewire = null) => ! CompanyResource::isArchivedTab($livewire))
                        ->before(fn ($records, $action) => CompanyResource::cancelIfDefaultCompany($records->pluck('id')->all(), $action))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title((__('support::filament/resources/company.table.bulk-actions.delete.notification.title')))
                                ->body(__('support::filament/resources/company.table.bulk-actions.delete.notification.body')),
                        ),
                    ForceDeleteBulkAction::make()
                        ->action(function (ForceDeleteBulkAction $action, Collection $records) {
                            try {
                                $records->each(fn (Model $record) => $record->forceDelete());
                            } catch (QueryException $e) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('support::filament/resources/company.table.bulk-actions.force-delete.notification.error.title'))
                                    ->body(__('support::filament/resources/company.table.bulk-actions.force-delete.notification.error.body'))
                                    ->send();

                                $action->cancel();
                            }
                        })
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title((__('support::filament/resources/company.table.bulk-actions.force-delete.notification.title')))
                                ->body(__('support::filament/resources/company.table.bulk-actions.force-delete.notification.body')),
                        ),
                    RestoreBulkAction::make()
                        ->visible(fn ($livewire = null) => CompanyResource::isArchivedTab($livewire))
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title((__('support::filament/resources/company.table.bulk-actions.restore.notification.title')))
                                ->body(__('support::filament/resources/company.table.bulk-actions.restore.notification.body')),
                        ),
                ]),
            ])
            ->checkIfRecordIsSelectableUsing(
                fn (Model $record): bool => true
            )
            ->reorderable('sort');
    }
}
