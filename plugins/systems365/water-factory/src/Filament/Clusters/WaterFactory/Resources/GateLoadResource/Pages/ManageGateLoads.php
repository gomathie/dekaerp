<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateLoadResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateLoadResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateSaleResource;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Services\GateLoading;

class ManageGateLoads extends ManageRecords
{
    protected static string $resource = GateLoadResource::class;

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/gate-load';

    /** One key per open form: a double click loads once (plan 13 A-GF-6). */
    public ?string $loadKey = null;

    public function mount(): void
    {
        parent::mount();

        $this->loadKey = (string) Str::uuid();
    }

    protected function getHeaderActions(): array
    {
        $companyId = (int) app(CompanyContext::class)->currentId();

        return [
            Action::make('loadWithoutInvoice')
                ->label(__(static::$lang.'.actions.load-without-invoice.label'))
                ->icon('heroicon-o-arrow-up-on-square')
                ->visible(fn (): bool => auth()->user()?->can('create', GateLoad::class) ?? false)
                ->schema([
                    ...GateSaleResource::partyFields($companyId, __(static::$lang.'.columns.quantity')),
                    Textarea::make('notes')->label(__(static::$lang.'.actions.load-without-invoice.notes'))->maxLength(1000),
                ])
                ->action(function (array $data, Action $action) use ($companyId): void {
                    try {
                        $load = app(GateLoading::class)->loadWithoutInvoice(Company::query()->findOrFail($companyId), $data, (string) $this->loadKey);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                        $action->halt();

                        return;
                    }

                    $this->loadKey = (string) Str::uuid();

                    GateSaleResource::notifyLoaded($load);
                }),
        ];
    }
}
