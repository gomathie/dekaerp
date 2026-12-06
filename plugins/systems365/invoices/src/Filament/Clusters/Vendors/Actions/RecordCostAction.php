<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Facades\FilamentView;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource;

/**
 * "Record a cost" (TRACE365 and HiTrace, 2026-12-02): staff could not tell a
 * supplier bill from an expense ("electricity comes from a supplier, so it
 * is a supplier bill"). The difference is when it is paid, not who supplied
 * it (Zoho Books, QuickBooks, Xero split the same way), with one exception:
 * goods for stock always go on a bill, the only way they reach stock.
 *
 * So the button asks those two questions and opens the right form. The rule
 * is decided here once, in destination(); the two lists and forms are
 * unchanged, and each create page still checks its own permission.
 */
class RecordCostAction extends Action
{
    public const LANG = 'invoices::filament/clusters/vendors/actions/record-cost';

    public static function getDefaultName(): ?string
    {
        return 'recordCost';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__(self::LANG.'.label'))
            ->icon('heroicon-o-question-mark-circle')
            ->color('gray')
            ->modalHeading(__(self::LANG.'.heading'))
            ->modalDescription(__(self::LANG.'.description'))
            ->modalSubmitActionLabel(__(self::LANG.'.submit'))
            ->modalWidth('lg')
            // Offered only to someone who may make both: with one of them the
            // list's own create button already is the only answer.
            ->visible(fn (): bool => BillResource::canCreate() && ExpenseResource::canCreate())
            ->schema([
                ToggleButtons::make('kind')
                    ->label(__(self::LANG.'.kind.label'))
                    ->options([
                        'stock'   => __(self::LANG.'.kind.stock'),
                        'service' => __(self::LANG.'.kind.service'),
                    ])
                    ->icons([
                        'stock'   => 'heroicon-o-cube',
                        'service' => 'heroicon-o-bolt',
                    ])
                    ->helperText(__(self::LANG.'.kind.hint'))
                    ->inline()
                    ->required()
                    ->live(),
                ToggleButtons::make('paid')
                    ->label(__(self::LANG.'.paid.label'))
                    ->options([
                        'yes' => __(self::LANG.'.paid.yes'),
                        'no'  => __(self::LANG.'.paid.no'),
                    ])
                    ->icons([
                        'yes' => 'heroicon-o-banknotes',
                        'no'  => 'heroicon-o-clock',
                    ])
                    ->helperText(__(self::LANG.'.paid.hint'))
                    ->inline()
                    ->visible(fn (Get $get): bool => $get('kind') === 'service')
                    ->required(fn (Get $get): bool => $get('kind') === 'service'),
            ])
            ->action(function (array $data, $livewire): void {
                $livewire->redirect(static::destination($data['kind'] ?? null, $data['paid'] ?? null), navigate: FilamentView::hasSpaMode());
            });
    }

    /**
     * The form for the answers: goods for stock, or anything not yet paid,
     * is a bill; a service or running cost already paid is an expense.
     */
    public static function destination(?string $kind, ?string $paid): string
    {
        if ($kind === 'service' && $paid === 'yes') {
            return ExpenseResource::getUrl('create');
        }

        return BillResource::getUrl('create');
    }
}
