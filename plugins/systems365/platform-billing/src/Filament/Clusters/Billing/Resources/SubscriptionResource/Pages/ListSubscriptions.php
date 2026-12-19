<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\SubscriptionResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\ListRecords;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\SubscriptionResource;
use Systems365\PlatformBilling\Filament\Concerns\NamesTheCompanyShown;

class ListSubscriptions extends ListRecords
{
    use NamesTheCompanyShown;

    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * View opens a side panel on this list (user, 2026-12-10). Filament would
     * otherwise turn it into a link to the view page, which stays for direct
     * addresses and notifications.
     */
    public function getDefaultActionUrl(Action $action): ?string
    {
        if ($action instanceof ViewAction) {
            return null;
        }

        return parent::getDefaultActionUrl($action);
    }
}
