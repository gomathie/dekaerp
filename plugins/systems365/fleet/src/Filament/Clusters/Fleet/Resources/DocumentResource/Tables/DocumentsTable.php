<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Services\DocumentChecker;
use Systems365\Fleet\Support\FleetFiles;
use Systems365\Support\Services\CompanyContext;

class DocumentsTable
{
    protected const LANG = 'fleet::records';

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subject')
                    ->label(__(self::LANG.'.fields.subject'))
                    ->state(fn (Document $record): string => $record->vehicle_id
                        ? ($record->vehicle?->registration_no ?? '—')
                        : ($record->driver?->name ?? '—'))
                    ->description(fn (Document $record): string => $record->vehicle_id
                        ? __(self::LANG.'.fields.subject-vehicle')
                        : __(self::LANG.'.fields.subject-driver')),
                TextColumn::make('type')
                    ->label(__(self::LANG.'.fields.type'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('number')
                    ->label(__(self::LANG.'.fields.number'))
                    ->placeholder('—')
                    ->searchable()
                    ->visibleFrom('md'),
                TextColumn::make('expires_at')
                    ->label(__(self::LANG.'.fields.expires-at'))
                    ->date()
                    ->badge()
                    ->placeholder(__(self::LANG.'.status.no-expiry'))
                    ->color(fn (Document $record): string => match (app(DocumentChecker::class)->status($record)) {
                        DocumentChecker::EXPIRED  => 'danger',
                        DocumentChecker::EXPIRING => 'warning',
                        default                   => 'success',
                    })
                    ->description(fn (Document $record): ?string => match ($status = app(DocumentChecker::class)->status($record)) {
                        DocumentChecker::EXPIRED, DocumentChecker::EXPIRING => __(self::LANG.'.status.'.$status),
                        default                                             => null,
                    })
                    ->sortable(),
                TextColumn::make('recurring_amount')
                    ->label(__(self::LANG.'.fields.recurring-amount'))
                    ->money(fn (Document $record): ?string => $record->currency?->code)
                    ->description(fn (Document $record): ?string => $record->period?->getLabel())
                    ->placeholder('—')
                    ->visible(fn (): bool => (bool) auth()->user()?->can(Document::FINANCIALS_PERMISSION))
                    ->visibleFrom('lg'),
                TextColumn::make('file_path')
                    ->label(__(self::LANG.'.fields.file'))
                    ->state(fn (Document $record): ?string => $record->file_path ? __(self::LANG.'.fields.open-file') : null)
                    ->url(fn (Document $record): ?string => FleetFiles::url((int) $record->company_id, $record->file_path), shouldOpenInNewTab: true)
                    ->placeholder('—')
                    ->visibleFrom('md'),
                TextColumn::make('company.name')
                    ->label(__(self::LANG.'.fields.company'))
                    ->visibleFrom('xl'),
            ])
            ->filters([
                TernaryFilter::make('attention')
                    ->label(__(self::LANG.'.filters.attention'))
                    ->trueLabel(__(self::LANG.'.status.expired'))
                    ->falseLabel(__(self::LANG.'.status.expiring'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereDate('expires_at', '<', today()),
                        false: fn (Builder $query) => $query->whereDate('expires_at', '>=', today())
                            ->whereDate('expires_at', '<=', today()->addDays(app(DocumentChecker::class)->alertDays((int) app(CompanyContext::class)->currentId()))),
                        blank: fn (Builder $query) => $query,
                    ),
                SelectFilter::make('type')
                    ->label(__(self::LANG.'.fields.type'))
                    ->options(DocumentType::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('expires_at');
    }
}
