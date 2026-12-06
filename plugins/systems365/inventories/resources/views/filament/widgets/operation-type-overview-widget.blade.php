<x-filament-widgets::widget>
    <div class="flex flex-col gap-y-6">
        <x-filament::tabs>
            <x-filament::tabs.item
                :active="$activeTab === 'all'"
                wire:click="$set('activeTab', 'all')"
            >
                {{ __('inventories::filament/widgets/operation-type-overview-widget.tabs.all') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$activeTab === 'incoming'"
                wire:click="$set('activeTab', 'incoming')"
            >
                {{ __('inventories::filament/widgets/operation-type-overview-widget.tabs.receipts') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$activeTab === 'outgoing'"
                wire:click="$set('activeTab', 'outgoing')"
            >
                {{ __('inventories::filament/widgets/operation-type-overview-widget.tabs.deliveries') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$activeTab === 'internal'"
                wire:click="$set('activeTab', 'internal')"
            >
                {{ __('inventories::filament/widgets/operation-type-overview-widget.tabs.internal') }}
            </x-filament::tabs.item>
        </x-filament::tabs>

        @php
            $operationTypes = $this->getOperationTypes();
        @endphp

        @if ($operationTypes->isEmpty())
            @php
                $noWarehouse = $this->hasNoWarehouse();
                $createUrl = $noWarehouse ? $this->createWarehouseUrl() : null;
                $lang = 'inventories::filament/widgets/operation-type-overview-widget.empty.'.($noWarehouse ? 'no-warehouse' : 'none');
            @endphp

            <x-filament::empty-state
                :icon="$noWarehouse ? 'heroicon-o-building-office-2' : 'heroicon-o-inbox'"
                :heading="__($lang.'.heading')"
                :description="__($lang.'.description')"
            >
                @if ($createUrl)
                    <x-slot name="footer">
                        <x-filament::button tag="a" :href="$createUrl" icon="heroicon-m-plus">
                            {{ __('inventories::filament/widgets/operation-type-overview-widget.empty.no-warehouse.action') }}
                        </x-filament::button>
                    </x-slot>
                @endif
            </x-filament::empty-state>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($operationTypes as $operationType)
                    @livewire(
                        'inventories-operation-type-card',
                        ['operationType' => $operationType],
                        key('operation-type-card-'.$operationType->id)
                    )
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
