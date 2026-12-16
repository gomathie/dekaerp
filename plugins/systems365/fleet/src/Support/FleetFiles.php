<?php

namespace Systems365\Fleet\Support;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Support\Support\CompanyStorage;

/**
 * Scans and receipts of fleet records (documents, fuel and service entries).
 *
 * The same rule as booking photos (VehicleBookingService::storePhoto()): the
 * type is read from the content, never the name or the browser's word; the
 * name is ours and random; the file lands under the record company's
 * prefix; and a stored path is accepted only if it has exactly that shape,
 * so no path typed into a request is ever saved.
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
        FleetAccess::ensureEnabled($companyId);

        $content = $file->get();
        $mime = is_string($content) ? (new finfo(FILEINFO_MIME_TYPE))->buffer($content) : false;

        if (! is_string($content)
            || strlen($content) > self::MAX_KB * 1024
            || ! is_string($mime)
            || ! array_key_exists($mime, self::TYPES)) {
            throw ValidationException::withMessages([$field => __('fleet::records.errors.file-type')]);
        }

        $path = CompanyStorage::run(
            $companyId,
            fn (): string|false => $file->storeAs($directory, Str::random(40).'.'.self::TYPES[$mime], 'public'),
        );

        if (! is_string($path) || ! static::isPath($path, $directory)) {
            throw ValidationException::withMessages([$field => __('fleet::records.errors.file-type')]);
        }

        return $path;
    }

    /**
     * One file directly in the folder with one of our own extensions: never a
     * sub-path, a traversal, or another folder.
     */
    public static function isPath(mixed $path, string $directory): bool
    {
        $extensions = implode('|', array_unique(array_values(self::TYPES)));

        return is_string($path)
            && preg_match('#^'.preg_quote($directory, '#').'/[A-Za-z0-9]{40}\.('.$extensions.')$#', $path) === 1;
    }

    public static function url(int $companyId, ?string $path): ?string
    {
        return filled($path) ? CompanyStorage::url($companyId, (string) $path) : null;
    }
}
