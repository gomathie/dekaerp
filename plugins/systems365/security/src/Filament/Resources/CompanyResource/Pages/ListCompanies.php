<?php

namespace Systems365\Security\Filament\Resources\CompanyResource\Pages;

use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Support\Filament\Resources\CompanyResource\Pages\ListCompanies as BaseListCompanies;

class ListCompanies extends BaseListCompanies
{
    protected static string $resource = CompanyResource::class;
}
