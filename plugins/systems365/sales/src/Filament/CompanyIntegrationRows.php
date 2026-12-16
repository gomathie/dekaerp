<?php

namespace Systems365\Sale\Filament;

use Illuminate\Support\Facades\Schema;
use Systems365\Sale\Models\BooksConnection;
use Systems365\Support\Filament\Clusters\Settings\Support\CompanyIntegrations;

/**
 * Each company's Zoho Books connection on Settings › Integrations (owner,
 * 2026-12-16). Status and time only: `last_error` holds Zoho's own text and
 * stays on the company's Zoho Books page (ZS: only its managers see it).
 */
class CompanyIntegrationRows
{
    public static function register(): void
    {
        CompanyIntegrations::register('sales.books', static fn (): array => static::rows());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rows(): array
    {
        // The provider boots where Sales is not installed.
        if (! Schema::hasTable('sales_books_connections')) {
            return [];
        }

        return BooksConnection::query()
            ->get()
            ->map(fn (BooksConnection $connection): array => [
                'company_id'    => (int) $connection->company_id,
                'service'       => 'books',
                'service_label' => __('sales::company-integrations.books.service'),
                'provider'      => $connection->organization_name ?: __('sales::filament/pages/books-sync.navigation'),
                'set_where'     => __('sales::company-integrations.books.set-where'),
                'status'        => static::status($connection),
                'checked_at'    => $connection->updated_at,
            ])
            ->all();
    }

    protected static function status(BooksConnection $connection): string
    {
        if ($connection->status === BooksConnection::BROKEN) {
            return CompanyIntegrations::FAILING;
        }

        if ($connection->status === BooksConnection::PENDING || $connection->paused_until?->isFuture()) {
            return CompanyIntegrations::WAITING;
        }

        return $connection->status === BooksConnection::ACTIVE ? CompanyIntegrations::WORKING : CompanyIntegrations::OFF;
    }
}
