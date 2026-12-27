<?php

namespace Systems365\Support\Filament\Resources\CompanyResource\Support;

use Filament\Forms\Components\FileUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\CompanyStorage;

/**
 * The company logo field files the logo under the company being edited.
 *
 * Why (2026-12-26, found setting company #10's logo): the tenant-s3 disk adds
 * `companies/<id>/` from the *active* company. A Super Admin working in their
 * own company who set a client's logo stored it under their own company's
 * folder, and every printed document of the client (PrintedDocument::logo(),
 * which reads the client's folder) showed no logo. So save, show and delete
 * run inside CompanyStorage::run() with the logo's own company.
 */
class CompanyLogoUpload
{
    public const DIRECTORY = 'company-logos';

    public static function configure(FileUpload $field): FileUpload
    {
        return $field
            ->image()
            ->disk('public')
            ->directory(self::DIRECTORY)
            ->visibility('public')
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file, ?Model $record): string => static::store($file, $record))
            ->getUploadedFileUsing(fn (string $file, ?Model $record): array => [
                'name' => basename($file),
                'size' => 0,
                'type' => null,
                'url'  => ($companyId = static::companyIdOf($record)) !== null
                    ? CompanyStorage::url($companyId, $file)
                    : Storage::disk('public')->url($file),
            ])
            ->deleteUploadedFileUsing(fn (string $file, ?Model $record): bool => (bool) static::inCompanyOf($record,
                fn (): bool => Storage::disk('public')->delete($file)));
    }

    /**
     * Store an uploaded logo under the folder of the company the partner row belongs to.
     */
    public static function store(UploadedFile $file, ?Model $partner): string
    {
        return (string) static::inCompanyOf($partner, fn (): string|false => $file->storePublicly(self::DIRECTORY, 'public'));
    }

    /**
     * The company whose logo this partner row carries; null on create, when
     * the company does not exist yet and the request's own company is used.
     */
    public static function companyIdOf(?Model $partner): ?int
    {
        if ($partner === null || ! $partner->exists) {
            return null;
        }

        $id = Company::withoutGlobalScopes()->where('partner_id', $partner->getKey())->value('id');

        return $id === null ? null : (int) $id;
    }

    protected static function inCompanyOf(?Model $partner, callable $callback): mixed
    {
        $companyId = static::companyIdOf($partner);

        return $companyId === null ? $callback() : CompanyStorage::run($companyId, $callback);
    }
}
