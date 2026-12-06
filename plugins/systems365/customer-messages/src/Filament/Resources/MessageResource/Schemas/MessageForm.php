<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\Schemas;

use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Services\MessageAudience;
use Systems365\CustomerMessage\Services\MessageSender;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\Partner\Enums\AccountType;
use Systems365\Partner\Models\Partner;
use Systems365\Partner\Models\Tag;
use Systems365\Support\Services\CompanySms;

/**
 * One form for one customer and for many (user, 2026-12-05: "single and in
 * bulk"). From a contact's page it opens with that customer chosen.
 */
class MessageForm
{
    public const LANG = 'customer-messages::messages.form';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__(self::LANG.'.sections.recipients'))
                    ->schema([
                        TextInput::make('title')
                            ->label(__(self::LANG.'.title'))
                            ->helperText(__(self::LANG.'.title-help'))
                            ->required()
                            ->maxLength(255),

                        Grid::make(2)->schema([
                            Toggle::make('send_sms')
                                ->label(__(self::LANG.'.send-sms'))
                                ->live(),
                            Toggle::make('send_email')
                                ->label(__(self::LANG.'.send-email'))
                                ->live(),
                        ]),

                        // Shown whenever SMS is chosen (user, 2026-12-05:
                        // "a warning to anyone sending SMS not to spam").
                        Callout::make(__(self::LANG.'.sms-warning.heading'))
                            ->description(__(self::LANG.'.sms-warning.body'))
                            ->icon(Heroicon::OutlinedExclamationTriangle)
                            ->color('warning')
                            ->visible(fn (Get $get): bool => (bool) $get('send_sms')),

                        Callout::make(__(self::LANG.'.no-sms-provider.heading'))
                            ->description(__(self::LANG.'.no-sms-provider.body'))
                            ->icon(Heroicon::OutlinedNoSymbol)
                            ->color('danger')
                            ->visible(fn (Get $get, ?Model $record): bool => (bool) $get('send_sms')
                                && ! CompanySms::provider(static::companyId($record))),

                        ToggleButtons::make('audience')
                            ->label(__(self::LANG.'.audience'))
                            ->options(Audience::class)
                            ->default(Audience::One->value)
                            ->inline()
                            ->required()
                            ->live(),

                        Select::make('partner_ids')
                            ->label(fn (Get $get): string => static::audience($get) === Audience::One
                                ? __(self::LANG.'.customer')
                                : __(self::LANG.'.customers'))
                            ->multiple()
                            ->maxItems(fn (Get $get): ?int => static::audience($get) === Audience::One ? 1 : null)
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search, ?Model $record): array => static::partnerSearch($search, $record))
                            ->getOptionLabelsUsing(fn (array $values, ?Model $record): array => static::partnerLabels($values, $record))
                            ->visible(fn (Get $get): bool => in_array(static::audience($get), [Audience::One, Audience::Picked], true))
                            ->required(fn (Get $get): bool => in_array(static::audience($get), [Audience::One, Audience::Picked], true))
                            // The options are this company's contacts, but a
                            // posted id is checked again: another company's
                            // customer must never be chosen.
                            ->rule(fn (?Model $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                                $ids = array_values(array_filter(array_map('intval', (array) $value)));

                                if ($ids !== [] && count(static::partnerLabels($ids, $record)) !== count(array_unique($ids))) {
                                    $fail(__(self::LANG.'.foreign-customer'));
                                }
                            })
                            ->live(),

                        Select::make('tag_id')
                            ->label(__(self::LANG.'.tag'))
                            ->options(fn (?Model $record): array => static::tagOptions($record))
                            ->searchable()
                            ->visible(fn (Get $get): bool => static::audience($get) === Audience::Tag)
                            ->required(fn (Get $get): bool => static::audience($get) === Audience::Tag)
                            ->in(fn (?Model $record): array => array_keys(static::tagOptions($record)))
                            ->live(),

                        Text::make(fn (Get $get, ?Model $record): string => static::countsLine($get, $record)),

                        Toggle::make('is_important')
                            ->label(__(self::LANG.'.important'))
                            ->helperText(__(self::LANG.'.important-help'))
                            ->live(),

                        Callout::make(__(self::LANG.'.important-warning.heading'))
                            ->description(__(self::LANG.'.important-warning.body'))
                            ->icon(Heroicon::OutlinedShieldExclamation)
                            ->color('danger')
                            ->visible(fn (Get $get): bool => (bool) $get('is_important')),
                    ]),

                Section::make(__(self::LANG.'.sections.content'))
                    ->schema([
                        TextInput::make('subject')
                            ->label(__(self::LANG.'.subject'))
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => (bool) $get('send_email'))
                            ->required(fn (Get $get): bool => (bool) $get('send_email')),

                        Textarea::make('body')
                            ->label(__(self::LANG.'.body'))
                            ->rows(6)
                            ->required()
                            ->maxLength(2000)
                            ->live(debounce: 500)
                            ->helperText(fn (Get $get, ?Model $record): string => static::bodyHelp($get, $record)),
                    ]),

                Section::make(__(self::LANG.'.sections.when'))
                    ->schema([
                        ToggleButtons::make('when')
                            ->hiddenLabel()
                            ->options([
                                'now'   => __(self::LANG.'.send-now'),
                                'later' => __(self::LANG.'.schedule'),
                            ])
                            ->default('now')
                            ->inline()
                            ->live()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (ToggleButtons $component, ?Model $record): void {
                                if ($record instanceof Message && $record->send_at?->isFuture()) {
                                    $component->state('later');
                                }
                            }),

                        DateTimePicker::make('send_at')
                            ->label(__(self::LANG.'.send-at'))
                            ->seconds(false)
                            ->minDate(now()->startOfMinute())
                            ->maxDate(now()->addYear())
                            ->visible(fn (Get $get): bool => $get('when') === 'later')
                            ->required(fn (Get $get): bool => $get('when') === 'later'),
                    ]),
            ]);
    }

    public static function companyId(?Model $record): ?int
    {
        return $record instanceof Message && $record->company_id
            ? (int) $record->company_id
            : CustomerMessageAccess::currentCompanyId();
    }

    protected static function audience(Get $get): Audience
    {
        $value = $get('audience');

        return $value instanceof Audience ? $value : (Audience::tryFrom((string) $value) ?? Audience::One);
    }

    /**
     * @return array<int, string>
     */
    protected static function partnerSearch(string $search, ?Model $record): array
    {
        $companyId = static::companyId($record);

        if (! $companyId) {
            return [];
        }

        return Partner::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('account_type', '!=', AccountType::ADDRESS->value)
            ->where(owned_by_company($companyId))
            ->where(fn ($query) => $query
                ->where('name', 'ilike', '%'.$search.'%')
                ->orWhere('email', 'ilike', '%'.$search.'%')
                ->orWhere('mobile', 'ilike', '%'.$search.'%')
                ->orWhere('phone', 'ilike', '%'.$search.'%'))
            ->orderBy('name')
            ->limit(50)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Only this company's contacts and shared ones come back, so a count
     * smaller than the ids asked for means a foreign id was posted.
     *
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    public static function partnerLabels(array $values, ?Model $record): array
    {
        $companyId = static::companyId($record);
        $ids = array_values(array_filter(array_map('intval', $values)));

        if (! $companyId || $ids === []) {
            return [];
        }

        return Partner::withoutGlobalScopes()
            ->whereKey($ids)
            ->whereNull('deleted_at')
            ->where('account_type', '!=', AccountType::ADDRESS->value)
            ->where(owned_by_company($companyId))
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected static function tagOptions(?Model $record): array
    {
        $companyId = static::companyId($record);

        if (! $companyId) {
            return [];
        }

        return Tag::withoutGlobalScopes()
            ->where(owned_by_company($companyId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    protected static function countsLine(Get $get, ?Model $record): string
    {
        $companyId = static::companyId($record);
        $audience = static::audience($get);

        if (! $companyId || ($audience === Audience::Tag && ! $get('tag_id'))) {
            return '';
        }

        $counts = app(MessageAudience::class)->counts($companyId, $audience, (int) $get('tag_id') ?: null, (array) $get('partner_ids'));

        $line = __(self::LANG.'.counts', [
            'customers' => $counts['customers'],
            'mobiles'   => $counts['mobiles'],
            'emails'    => $counts['emails'],
        ]);

        if ($counts['opted_out'] > 0) {
            $line .= ' · '.trans_choice(self::LANG.'.counts-opted-out', $counts['opted_out'], ['count' => $counts['opted_out']]);
        }

        return $line;
    }

    protected static function bodyHelp(Get $get, ?Model $record): string
    {
        $help = __(self::LANG.'.body-help');

        if (! $get('send_sms')) {
            return $help;
        }

        $size = MessageSender::smsSize((string) $get('body'));

        return $help.' · '.trans_choice(self::LANG.'.sms-size', $size['parts'], [
            'characters' => $size['characters'],
            'parts'      => $size['parts'],
        ]);
    }
}
