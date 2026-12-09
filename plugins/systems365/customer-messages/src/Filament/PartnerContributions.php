<?php

namespace Systems365\CustomerMessage\Filament;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Models\Recipient;
use Systems365\CustomerMessage\Services\MessageAudience;
use Systems365\CustomerMessage\Services\OptOuts;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry;
use Systems365\Partner\Models\Partner;

/**
 * On a contact's page: "Send message", "Stop messages" / "Allow messages",
 * and a Messages tab with what was sent. On the Contacts list: "Send
 * message" for the contacts ticked (user, 2026-12-07: messages are part of
 * Contacts). Contributed through the registry; the contacts plugin is not
 * edited and never references this one.
 *
 * Icon buttons with a tooltip (user, 2026-12-05: keep the page clean).
 */
class PartnerContributions
{
    public const LANG = 'customer-messages::messages.contact';

    /** Where the contacts ticked on the list wait for the new-message form. */
    public const PICKED_SESSION_KEY = 'customer-messages.picked';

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

        PartnerSchemaRegistry::table('bulkActions', fn (): array => [static::bulkSendAction()]);
    }

    /**
     * Keeps the contacts ticked on the list for the new-message form, and
     * says whether they were accepted.
     *
     * Checked on the server, whatever the list showed: the sender must be
     * allowed to write messages in the current company, and every id must
     * be one MessageAudience would send to from that company (its own
     * contacts and shared ones). One foreign, deleted or unknown id refuses
     * the whole selection; dropping it silently would send to fewer people
     * than were ticked. In "All companies" mode a Super Admin can tick
     * another client's contact, which is exactly what this refuses.
     *
     * The ids wait in the session, not in the link: a selection of
     * hundreds does not fit in a URL, and a link could be edited.
     *
     * @param  array<int, mixed>  $partnerIds
     */
    public static function pickForMessage(array $partnerIds): bool
    {
        $companyId = CustomerMessageAccess::currentCompanyId();

        if (! CustomerMessageAccess::allows(auth()->user(), $companyId, 'create')) {
            return false;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $partnerIds))));

        if ($ids === []) {
            return false;
        }

        $own = static::messageable((int) $companyId, $ids);

        if (count($own) !== count($ids)) {
            return false;
        }

        session()->put(self::PICKED_SESSION_KEY, ['company_id' => (int) $companyId, 'partner_ids' => $own]);

        return true;
    }

    /**
     * The contacts kept by pickForMessage(), once, for the new-message
     * form. Asked again here: the company may have been switched, or a
     * contact deleted, between the list and the form.
     *
     * @return list<int>
     */
    public static function takePicked(): array
    {
        $picked = session()->pull(self::PICKED_SESSION_KEY);
        $companyId = CustomerMessageAccess::currentCompanyId();

        if (! is_array($picked) || ! $companyId || (int) ($picked['company_id'] ?? 0) !== $companyId) {
            return [];
        }

        return static::messageable($companyId, (array) ($picked['partner_ids'] ?? []));
    }

    /**
     * Which of these ids the company may message. MessageAudience is the
     * one rule; nothing is decided here.
     *
     * @param  array<int, mixed>  $partnerIds
     * @return list<int>
     */
    protected static function messageable(int $companyId, array $partnerIds): array
    {
        return app(MessageAudience::class)
            ->query($companyId, Audience::Picked, null, $partnerIds)
            ->pluck((new Partner)->getQualifiedKeyName())
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    protected static function bulkSendAction(): BulkAction
    {
        return BulkAction::make('customerMessagesSendMany')
            ->label(__(self::LANG.'.send'))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->visible(fn (): bool => static::routesReady()
                && CustomerMessageAccess::allows(auth()->user(), CustomerMessageAccess::currentCompanyId(), 'create'))
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, $livewire): void {
                // Asked again on the server: visibility is not the check.
                if (! static::pickForMessage($records->modelKeys())) {
                    Notification::make()
                        ->danger()
                        ->title(__(self::LANG.'.bulk-refused'))
                        ->body(__(self::LANG.'.bulk-refused-body'))
                        ->send();

                    return;
                }

                $livewire->redirect(MessageResource::getUrl('create'));
            });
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
     * The resource is always registered now (core plugin, 2026-12-07), but
     * a route cache built by the release before this one does not hold it
     * yet. A link to a missing route would take the contact page down
     * (AGENTS.md, Sentry DEKAERP-2J/2K), so the route is still checked.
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
