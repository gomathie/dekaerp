<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateCollectionResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Journal;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateCollectionResource;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Services\GateCollections;

class ManageGateCollections extends ManageRecords
{
    protected static string $resource = GateCollectionResource::class;

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/gate-collection';

    /** One key per open form: a double click records once (plan 13 A-GF-6). */
    public ?string $recordKey = null;

    public ?string $handoverKey = null;

    public function mount(): void
    {
        parent::mount();

        $this->recordKey = (string) Str::uuid();
        $this->handoverKey = (string) Str::uuid();
    }

    protected function getHeaderActions(): array
    {
        $companyId = (int) app(CompanyContext::class)->currentId();
        $service = app(GateCollections::class);

        return [
            Action::make('record')
                ->label(__(static::$lang.'.actions.record.label'))
                ->icon('heroicon-o-plus-circle')
                ->visible(fn (): bool => auth()->user()?->can('create', GateCollection::class) ?? false)
                ->schema([
                    Select::make('gate_load_id')
                        ->label(__(static::$lang.'.actions.record.load'))
                        ->options(fn (): array => GateLoad::query()
                            ->whereIn('payment_state', ['unpaid', 'with_security'])
                            ->latest('loaded_at')
                            ->limit(100)
                            ->get()
                            ->mapWithKeys(fn (GateLoad $load): array => [$load->id => trim(($load->vehicle_registration ?? '').' · '.($load->driver_name ?? '').' · '.$load->quantity, ' ·')])
                            ->all())
                        ->searchable(),
                    Select::make('customer_id')
                        ->label(__(static::$lang.'.columns.customer'))
                        ->options(fn (): array => Partner::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all())
                        ->searchable()
                        ->hidden(fn ($get): bool => filled($get('gate_load_id'))),
                    TextInput::make('amount')->label(__(static::$lang.'.columns.amount'))->numeric()->minValue(0.01)->required(),
                    Select::make('method')
                        ->label(__(static::$lang.'.columns.method'))
                        ->options(['cash' => __(static::$lang.'.methods.cash'), 'momo' => __(static::$lang.'.methods.momo')])
                        ->default('cash')
                        ->live()
                        ->required(),
                    TextInput::make('reference')
                        ->label(__(static::$lang.'.columns.reference'))
                        ->maxLength(100)
                        ->visible(fn ($get): bool => $get('method') === 'momo')
                        ->required(fn ($get): bool => $get('method') === 'momo'),
                    // D-GF-16: shown only to someone who may record for a guard who phoned it in.
                    Select::make('collected_by_id')
                        ->label(__(static::$lang.'.actions.record.held-by'))
                        ->helperText(__(static::$lang.'.actions.record.held-by-help'))
                        ->options(fn (): array => $service->securityPeople($companyId)->pluck('name', 'id')->all())
                        ->searchable()
                        ->visible(fn (): bool => auth()->user()?->can('recordForOthers', GateCollection::class) ?? false),
                    TextInput::make('collected_by_name')
                        ->label(__(static::$lang.'.actions.record.held-by-name'))
                        ->maxLength(255)
                        ->visible(fn ($get): bool => blank($get('collected_by_id')) && (auth()->user()?->can('recordForOthers', GateCollection::class) ?? false)),
                ])
                ->action(function (array $data, Action $action) use ($companyId, $service): void {
                    try {
                        $service->record(Company::query()->findOrFail($companyId), $data, (string) $this->recordKey);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                        $action->halt();

                        return;
                    }

                    $this->recordKey = (string) Str::uuid();

                    Notification::make()->success()->title(__(static::$lang.'.actions.record.notification'))->send();
                }),
            Action::make('handover')
                ->label(__(static::$lang.'.actions.handover.label'))
                ->icon('heroicon-o-hand-raised')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('handover', GateCollection::class) ?? false)
                ->schema([
                    CheckboxList::make('collections')
                        ->label(__(static::$lang.'.actions.handover.collections'))
                        ->options(fn (): array => GateCollection::query()
                            ->where('state', 'held')
                            ->orderBy('collected_at')
                            ->get()
                            ->mapWithKeys(fn (GateCollection $collection): array => [
                                $collection->id => $collection->holderName().' · '.number_format((float) $collection->amount, 2).' · '.__(static::$lang.'.methods.'.$collection->method)
                                    .($collection->source === 'phone' ? ' · '.__(static::$lang.'.reported-by-phone') : ''),
                            ])
                            ->all())
                        ->default(fn (): array => GateCollection::query()->where('state', 'held')->pluck('id')->all())
                        ->required(),
                    TextInput::make('counted')->label(__(static::$lang.'.actions.handover.counted'))->numeric()->minValue(0)->required(),
                    Select::make('journal_id')
                        ->label(__('water-factory::filament/clusters/water-factory/resources/gate-sale.actions.sell.paid-into'))
                        ->options(fn (): array => Journal::query()
                            ->where('company_id', $companyId)
                            ->whereIn('type', [JournalType::CASH, JournalType::BANK])
                            ->pluck('name', 'id')
                            ->all())
                        ->required(),
                ])
                ->action(function (array $data, Action $action) use ($companyId, $service): void {
                    try {
                        $handover = $service->handover(
                            Company::query()->findOrFail($companyId),
                            $data['collections'] ?? [],
                            $data['counted'] ?? null,
                            (int) $data['journal_id'],
                            (string) $this->handoverKey,
                        );
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                        $action->halt();

                        return;
                    }

                    $this->handoverKey = (string) Str::uuid();

                    $handover->difference_id
                        ? Notification::make()->warning()->title(__(static::$lang.'.actions.handover.short'))->send()
                        : Notification::make()->success()->title(__(static::$lang.'.actions.handover.notification'))->send();
                }),
        ];
    }
}
