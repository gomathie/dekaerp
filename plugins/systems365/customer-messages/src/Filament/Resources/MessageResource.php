<?php

namespace Systems365\CustomerMessage\Filament\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages\CreateMessage;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages\EditMessage;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages\ListMessages;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages\ViewMessage;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\RelationManagers\RecipientsRelationManager;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Schemas\MessageForm;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Schemas\MessageInfolist;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Tables\MessagesTable;
use Systems365\CustomerMessage\Models\Message;
use Systems365\Support\Enums\NavigationGroup;
use UnitEnum;

class MessageResource extends Resource
{
    protected static ?string $model = Message::class;

    protected static string|BackedEnum|null $navigationIcon = 'icon-customer-messages';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'customer-messages';

    protected static ?string $recordTitleAttribute = 'title';

    public static string $lang = 'customer-messages::messages';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return NavigationGroup::Contact;
    }

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __(static::$lang.'.model.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation');
    }

    /**
     * The policy says yes to an editable message. A super admin skips the
     * policy, so a sent message is refused here as well: it is history.
     */
    public static function canEdit(Model $record): bool
    {
        return $record instanceof Message && $record->status->isEditable() && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof Message && $record->status->isEditable() && parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return MessageForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MessageInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MessagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RecipientsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListMessages::route('/'),
            'create' => CreateMessage::route('/create'),
            'view'   => ViewMessage::route('/{record}'),
            'edit'   => EditMessage::route('/{record}/edit'),
        ];
    }
}
