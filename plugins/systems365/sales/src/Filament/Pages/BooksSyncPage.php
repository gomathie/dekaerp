<?php

namespace Systems365\Sale\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Systems365\Sale\Models\BooksConnection;
use Systems365\Sale\Models\BooksSyncItem;
use Systems365\Sale\Services\BooksSync\BooksSync;
use Systems365\Sale\Services\BooksSync\ZohoBooksClient;
use Systems365\Support\Filament\Clusters\Settings;

/**
 * Zoho Books sync for the company itself (plan 10): connect, see what was
 * sent, and retry what was not.
 *
 * Who: BooksSync::mayManage() (an active Super Admin, or a Company Admin
 * who is a member of the company). Every action calls the service, which
 * checks again; the page only decides what is shown. The company is always
 * the current one from the session, never an id from the request.
 *
 * This address is also where Zoho sends the administrator back after
 * signing in (the redirect address registered with Zoho), so the slug must
 * not change.
 */
class BooksSyncPage extends Page
{
    protected static ?string $cluster = Settings::class;

    protected const LANG = 'sales::filament/pages/books-sync';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    // Beside the Zoho comparison page in "Company and users".
    protected static ?int $navigationSort = -81;

    protected static ?string $slug = 'zoho-books';

    protected string $view = 'sales::filament.pages.books-sync';

    public static function canAccess(): bool
    {
        return app(BooksSync::class)->mayManage(auth()->user(), current_company_id());
    }

    /**
     * Listed once DEKA has its Zoho client, or for a company already
     * connected: until then there is nothing to do here.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess()
            && (ZohoBooksClient::configured() || app(BooksSync::class)->connection((int) current_company_id()) !== null);
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return __('support::filament/clusters/settings/pages/settings.groups.company-and-users');
    }

    public static function getNavigationLabel(): string
    {
        return __(self::LANG.'.navigation');
    }

    public function getTitle(): string
    {
        return __(self::LANG.'.title');
    }

    /**
     * Zoho sends the administrator back here with a one-time code.
     */
    public function mount(): void
    {
        $code = request()->query('code');
        $state = request()->query('state');

        if (! is_string($code) && ! request()->has('error')) {
            return;
        }

        if (is_string($code) && is_string($state)) {
            $this->attempt(fn () => app(BooksSync::class)->completeAuthorization(
                auth()->user(),
                (int) current_company_id(),
                $state,
                $code,
                is_string(request()->query('location')) ? request()->query('location') : null,
                static::getUrl(),
            ), __(self::LANG.'.notices.connected'));
        } else {
            Notification::make()->title(__(self::LANG.'.errors.cancelled'))->warning()->send();
        }

        // The code must not stay in the address bar or the history.
        $this->redirect(static::getUrl());
    }

    public function connect(): void
    {
        $this->attempt(function (): void {
            $this->redirect(app(BooksSync::class)->authorizeUrl(auth()->user(), (int) current_company_id(), static::getUrl()));
        });
    }

    public function chooseOrganization(string $organizationId): void
    {
        $this->attempt(
            fn () => app(BooksSync::class)->chooseOrganization(auth()->user(), (int) current_company_id(), $organizationId),
            __(self::LANG.'.notices.connected'),
        );
    }

    public function disconnect(): void
    {
        $this->attempt(
            fn () => app(BooksSync::class)->disconnect(auth()->user(), (int) current_company_id()),
            __(self::LANG.'.notices.disconnected'),
        );
    }

    public function retry(?int $itemId = null): void
    {
        $this->attempt(
            fn () => app(BooksSync::class)->retry(auth()->user(), (int) current_company_id(), $itemId),
            __(self::LANG.'.notices.retrying'),
        );
    }

    public function skip(int $itemId): void
    {
        $this->attempt(fn () => app(BooksSync::class)->skip(auth()->user(), (int) current_company_id(), $itemId));
    }

    public function connection(): ?BooksConnection
    {
        return BooksConnection::query()->where('company_id', current_company_id())->first();
    }

    /**
     * Organisations to choose from while the connection is not active yet.
     * Names and ids only; the tokens never leave the model.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function organizations(): array
    {
        $connection = $this->connection();

        return $connection?->status === BooksConnection::PENDING ? (array) ($connection->options['organizations'] ?? []) : [];
    }

    /**
     * @return array{sent_today: int, waiting: int, failed: int}
     */
    public function counts(): array
    {
        return app(BooksSync::class)->counts((int) current_company_id());
    }

    /**
     * @return Collection<int, BooksSyncItem>
     */
    public function notSent(): Collection
    {
        return BooksSyncItem::query()
            ->where('company_id', current_company_id())
            ->where('status', BooksSyncItem::FAILED)
            ->latest('updated_at')
            ->limit(100)
            ->get();
    }

    /**
     * @return Collection<int, BooksSyncItem>
     */
    public function recent(): Collection
    {
        return BooksSyncItem::query()
            ->where('company_id', current_company_id())
            ->where('status', BooksSyncItem::SENT)
            ->latest('sent_at')
            ->limit(10)
            ->get();
    }

    public function isConfigured(): bool
    {
        return ZohoBooksClient::configured();
    }

    protected function attempt(callable $callback, ?string $done = null): void
    {
        try {
            $callback();

            if ($done) {
                Notification::make()->title($done)->success()->send();
            }
        } catch (ValidationException $exception) {
            Notification::make()->title(collect($exception->errors())->flatten()->first())->danger()->send();
        }
    }
}
