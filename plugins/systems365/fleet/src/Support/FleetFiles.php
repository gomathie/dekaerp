<?php

namespace Systems365\Fleet\Support;

use Illuminate\Http\UploadedFile;
use Systems365\Support\Support\CompanyFiles;

/**
 * Scans and receipts of fleet records (documents, fuel and service entries).
 *
 * The rule itself is support's CompanyFiles (plan 12 Task 3, D-SOP-10): the
 * type is read from the content, never the name or the browser's word; the
 * name is ours and random; the file lands under the record company's
 * prefix; and a stored path is accepted only if it has exactly that shape,
 * so no path typed into a request is ever saved. This class keeps Fleet's
 * types, size and message, and the Fleet module check, which support cannot
 * make (support names no module).
 *
 * It calls CompanyFiles rather than extending it (review 2026-12-17): a
 * subclass would also offer CompanyFiles::storeFile() as
 * FleetFiles::storeFile(), a public way to store a fleet file that skips the
 * FleetAccess check.
 */
class FleetFiles
{
    public const MAX_KB = 10240;

    /**
     * @var array<string, string> content type => our extension
     */
    public const TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
    ];

    public static function store(UploadedFile $file, int $companyId, string $directory, string $field = 'file_path'): string
    {
        // A company without Fleet stores nothing, whoever acts.
        FleetAccess::ensureEnabled($companyId);

        return CompanyFiles::storeFile(
            $file,
            $companyId,
            $directory,
            self::TYPES,
            self::MAX_KB,
            $field,
            __('fleet::records.errors.file-type'),
        );
    }

    public static function isPath(mixed $path, string $directory): bool
    {
        return CompanyFiles::isStoredPath($path, $directory, array_values(self::TYPES));
    }

    public static function url(int $companyId, ?string $path): ?string
    {
        return CompanyFiles::urlFor($companyId, $path);
    }
}
