<?php

namespace Systems365\CustomerMessage\Filament;

use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Models\Recipient;
use Systems365\CustomerMessage\Services\OptOuts;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry;
use Systems365\Partner\Models\Partner;

/**
 * On a contact's page: "Send message", "Stop messages" / "Allow messages",
 * and a Messages tab with what was sent. Contributed through the registry;
 * the contacts plugin is not edited and never references this one.
 *
 * Icon buttons with a tooltip (user, 2026-12-05: keep the page clean).
 */
class PartnerContributions
{
    public const LANG = 'customer-messages::messages.contact';

    /** packageBooted() runs again and the registry is static. */
    protected static bool $registered = false;

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        PartnerSchemaRegistry::actions('view.header', fn (): array => [
            static::sendAction(),
            static::optOutAction(),
            static::optInAction(),
        ]);

        PartnerSchemaRegistry::infolist('tabs.append', fn (): array => [static::tab()]);
    }

    /**
     * The company whose messages this contact receives: its own, or the
     * current one for a shared contact.
     */
    public static function companyId(Partner $partner): ?int
    {
        return $partner->company_id ? (int) $partner->company_id : CustomerMessageAccess::currentCompanyId();
    }

    protected static function allows(?Model $record, string $ability): bool
    {
        return $record instanceof Partner
            && static::routesReady()
            && CustomerMessageAccess::allows(auth()->user(), static::companyId($record), $ability);
    }

    /**
     * The resource registers only once the plugin is installed. With routes
     * cached before that, a link to it would take the contact page down
     * (AGENTS.md, Sentry DEKAERP-2J/2K), so the route is checked first.
     */
    protected static function routesReady(): bool
    {
        return Route::has(MessageResource::getRouteBaseName().'.create');
    }

    protected static function sendAction(): Action
    {
        return Action::make('customerMessagesSend')
            ->label(__(self::LANG.'.send'))
            ->tooltip(__(self::LANG.'.send'))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->iconButton()
            ->color('primary')
            ->visible(fn (?Model $record): bool => static::allows($record, 'create')
                && (int) static::companyId($record) === CustomerMessageAccess::currentCompanyId())
            ->url(fn (Partner $record): string => MessageResource::getUrl('create', ['partner' => $record->getKey()]));
    }

    protected static function optOutAction(): Action
    {
        return Action::make('customerMessagesOptOut')
            ->label(__(self::LANG.'.stop'))
            ->tooltip(__(self::LANG.'.stop-tooltip'))
            ->icon(Heroicon::OutlinedBellSlash)
            ->iconButton()
            ->color('gray')
            ->visible(fn (?Model $record): bool => static::allows($record, 'update')
                && ! app(OptOuts::class)->isOptedOut(static::companyId($record), (int) $record->getKey()))
            ->requiresConfirmation()
            ->modalDescription(__(self::LANG.'.stop-description'))
            ->action(function (Partner $record): void {
                // Asked again on the server: visibility is not the check.
                abort_unless(static::allows($record, 'update'), 403);

                app(OptOuts::class)->optOut(static::companyId($record), (int) $record->getKey(), OptOuts::SOURCE_STAFF, auth()->user());

                Notification::make()->success()->title(__(self::LANG.'.stopped'))->send();
            });
    }

    protected static function optInAction(): Action
    {
        return Action::make('customerMessagesOptIn')
            ->label(__(self::LANG.'.allow'))
            ->tooltip(__(self::LANG.'.allow-tooltip'))
            ->icon(Heroicon::OutlinedBell)
            ->iconButton()
            ->color('warning')
            ->visible(fn (?Model $record): bool => static::allows($record, 'update')
                && app(OptOuts::class)->isOptedOut(static::companyId($record), (int) $record->getKey()))
            ->requiresConfirmation()
            ->modalDescription(__(self::LANG.'.allow-description'))
            ->action(function (Partner $record): void {
                abort_unless(static::allows($record, 'update'), 403);

                app(OptOuts::class)->optIn(static::companyId($record), (int) $record->getKey());

                Notification::make()->success()->title(__(self::LANG.'.allowed'))->send();
            });
    }

    protected static function tab(): Tab
    {
        return Tab::make(__(self::LANG.'.tab'))
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->visible(fn (?Model $record): bool => static::allows($record, 'view_any'))
            ->schema([
                TextEntry::make('customer_messages_opt_out')
                    ->hiddenLabel()
                    ->badge()
                    ->state(fn (?Model $record): string => static::allows($record, 'view_any')
                        && app(OptOuts::class)->isOptedOut(static::companyId($record), (int) $record->getKey())
                        ? __(self::LANG.'.opted-out')
                        : __(self::LANG.'.receives'))
                    ->color(fn (?Model $record): string => static::allows($record, 'view_any')
                        && app(OptOuts::class)->isOptedOut(static::companyId($record), (int) $record->getKey())
                        ? 'warning'
                        : 'success'),
                TextEntry::make('customer_messages_history')
                    ->label(__(self::LANG.'.history'))
                    ->html()
                    ->state(fn (?Model $record): HtmlString => static::history($record)),
            ]);
    }

    /**
     * The last messages this contact was sent, from this company. Every
     * value is escaped.
     */
    protected static function history(?Model $record): HtmlString
    {
        if (! static::allows($record, 'view_any')) {
            return new HtmlString('');
        }

        $rows = Recipient::query()
            ->where('partner_id', $record->getKey())
            ->where('company_id', static::companyId($record))
            ->with('message:id,title')
            ->latest('id')
            ->limit(10)
            ->get();

        if ($rows->isEmpty()) {
            return new HtmlString(e(__(self::LANG.'.empty')));
        }

        return new HtmlString($rows->map(function (Recipient $row): string {
            $title = e((string) $row->message?->title);
            $url = $row->message instanceof Message ? e(MessageResource::getUrl('view', ['record' => $row->message])) : null;
            $link = $url ? '<a href="'.$url.'" class="underline">'.$title.'</a>' : $title;
            $date = $row->sent_at ? ' — '.e($row->sent_at->toFormattedDateString()) : '';

            return $link.' — '.e($row->channel->getLabel()).' — '.e($row->status->getLabel()).$date;
        })->implode('<br>'));
    }
}
