<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages;

use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Services\ClosingReports;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Daily closing report and bagger output and pay (plan 13 GF-10). The
 * company is read from the session on every request, never kept in the
 * page's state; the dates are only the period asked for.
 */
class ClosingReport extends Page
{
    use ChecksPagePermission;
    use HasPageShield;

    protected static ?string $cluster = WaterFactory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?int $navigationSort = 9;

    protected static ?string $slug = 'closing-report';

    protected string $view = 'water-factory::filament.clusters.water-factory.pages.closing-report';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/pages/closing-report';

    public string $date = '';

    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public static function canAccess(): bool
    {
        // The module and the page's own permission; the module alone opened
        // pages to everyone (AGENTS.md, "A page's own canAccess()").
        return WaterFactoryAccess::enabledForCurrent() && static::hasPagePermission();
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_water_factory_closing_report';
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    /** @return array<string, mixed> */
    public function dayReport(): array
    {
        return app(ClosingReports::class)->day($this->company(), $this->safeDate($this->date));
    }

    /** @return list<array<string, mixed>> */
    public function baggerReport(): array
    {
        return app(ClosingReports::class)->baggers($this->company(), $this->safeDate($this->from), $this->safeDate($this->to));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('dayPdf')
                ->label(__(static::$lang.'.actions.day-pdf'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn (): StreamedResponse => $this->pdf('day', ['report' => $this->dayReport()], 'closing-'.$this->safeDate($this->date))),
            Action::make('baggerPdf')
                ->label(__(static::$lang.'.actions.bagger-pdf'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn (): StreamedResponse => $this->pdf('baggers', [
                    'rows' => $this->baggerReport(), 'from' => $this->safeDate($this->from), 'to' => $this->safeDate($this->to),
                    'currency' => $this->company()->currency?->symbol,
                ], 'bagger-pay-'.$this->safeDate($this->from).'-'.$this->safeDate($this->to))),
        ];
    }

    /** @param array<string, mixed> $data */
    protected function pdf(string $view, array $data, string $name): StreamedResponse
    {
        $pdf = Pdf::loadView('water-factory::pdfs.'.$view, $data + ['company' => $this->company()]);

        return response()->streamDownload(fn () => print ($pdf->output()), $name.'.pdf');
    }

    protected function company(): Company
    {
        return Company::query()->findOrFail(app(CompanyContext::class)->currentId());
    }

    /** A typed date that is not a date falls back to today, never an error page. */
    protected function safeDate(string $value): string
    {
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }
}
