<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource;
use Systems365\PlatformBilling\Filament\Support\ReportsServiceFailure;
use Systems365\PlatformBilling\Services\PlanCatalog;
use Systems365\Security\Models\User;
use Throwable;

class CreatePlan extends CreateRecord
{
    protected static string $resource = PlanResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        if (! $actor instanceof User) {
            abort(403);
        }

        try {
            return app(PlanCatalog::class)->createPlan($actor, $data);
        } catch (Throwable $exception) {
            ReportsServiceFailure::haltOnForm($this, $exception);
        }
    }
}
