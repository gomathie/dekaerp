<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateSaleResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Journal;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateSaleResource;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Services\GateSales;

class ManageGateSales extends ManageRecords
{
    protected static string $resource = GateSaleResource::class;

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/gate-sale';

    /** One key per open form: a double click sells once (plan 13 A-GF-6). */
    public ?string $saleKey = null;

    /** One key per open Load form, for the same reason (review of GF-5: a new key per click loaded twice). */
    public ?string $loadKey = null;

    public function mount(): void
    {
        parent::mount();

        $this->saleKey = (string) Str::uuid();
        $this->loadKey = (string) Str::uuid();
    }

    protected function getHeaderActions(): array
    {
        $companyId = (int) app(CompanyContext::class)->currentId();

        return [
            Action::make('sell')
                ->label(__(static::$lang.'.actions.sell.label'))
                ->icon('heroicon-o-banknotes')
                ->visible(fn (): bool => auth()->user()?->can('create', GateSale::class) ?? false)
                ->schema([
                    ...GateSaleResource::partyFields($companyId, __(static::$lang.'.columns.sold')),
                    Toggle::make('on_credit')->label(__(static::$lang.'.actions.sell.on-credit'))->live(),
                    Select::make('journal_id')
                        ->label(__(static::$lang.'.actions.sell.paid-into'))
                        ->options(fn (): array => Journal::query()
                            ->where('company_id', $companyId)
                            ->whereIn('type', [JournalType::CASH, JournalType::BANK])
                            ->pluck('name', 'id')
                            ->all())
                        ->hidden(fn ($get): bool => (bool) $get('on_credit'))
                        ->required(fn ($get): bool => ! $get('on_credit')),
                ])
                ->action(function (array $data, Action $action) use ($companyId): void {
                    try {
                        app(GateSales::class)->sell(Company::query()->findOrFail($companyId), $data, (string) $this->saleKey);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                        $action->halt();

                        return;
                    }

                    $this->saleKey = (string) Str::uuid();

                    Notification::make()->success()->title(__(static::$lang.'.actions.sell.notification'))->send();
                }),
        ];
    }
}
