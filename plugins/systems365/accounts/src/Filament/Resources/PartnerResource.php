<?php

namespace Systems365\Account\Filament\Resources;

use Filament\Resources\Pages\Page;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\CreatePartner;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\EditPartner;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\ListPartners;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageAddresses;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageBankAccounts;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageContacts;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\ViewPartner;
use Systems365\Account\Filament\Resources\PartnerResource\RelationManagers\BankAccountsRelationManager;
use Systems365\Account\Models\Partner;
use Systems365\Partner\Filament\Resources\PartnerResource as BasePartnerResource;

class PartnerResource extends BasePartnerResource
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $model = Partner::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function table(Table $table): Table
    {
        $table = parent::table($table);

        $table->contentGrid([
            'sm'  => 1,
            'md'  => 2,
            'xl'  => 3,
            '2xl' => 3,
        ]);

        return $table;
    }

    public static function getRelations(): array
    {
        return [
            ...parent::getRelations(),
            RelationGroup::make('Bank Accounts', [
                BankAccountsRelationManager::class,
            ])
                ->icon('heroicon-o-banknotes'),
        ];
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewPartner::class,
            EditPartner::class,
            ManageContacts::class,
            ManageAddresses::class,
            ManageBankAccounts::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'         => ListPartners::route('/'),
            'create'        => CreatePartner::route('/create'),
            'edit'          => EditPartner::route('/{record}/edit'),
            'view'          => ViewPartner::route('/{record}'),
            'contacts'      => ManageContacts::route('/{record}/contacts'),
            'addresses'     => ManageAddresses::route('/{record}/addresses'),
            'bank-accounts' => ManageBankAccounts::route('/{record}/bank-accounts'),
        ];
    }
}
