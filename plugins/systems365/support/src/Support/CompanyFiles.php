<?php

namespace Systems365\Support\Support;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The one rule for files a company's users upload (plan 12 Task 3,
 * D-SOP-10): scans, receipts, step photos, attachments.
 *
 *  - The type is read from the file's bytes (finfo), never from its name or
 *    the browser's word: a script named photo.jpg is a script.
 *  - Types that a browser can run when opened from our domain (SVG, HTML,
 *    XML, scripts) are refused here whatever a caller lists.
 *  - The name is ours and random, with our own extension for the type that
 *    was read, so nothing the uploader typed reaches the disk.
 *  - The file lands under the record company's prefix (CompanyStorage::run),
 *    never the actor's: a staff member working in another company must not
 *    file one tenant's photo under another.
 *  - A stored path is accepted back only in exactly the shape written here,
 *    so no path typed into a request is ever saved.
 *
 * Moved from Fleet's FleetFiles (which now delegates here) so modules share
 * one rule. Support names no module: each caller (FleetFiles,
 * ProcedureFiles) passes its own folder, types and size and repeats its own
 * module and permission checks before calling.
 */
class CompanyFiles
{
    /**
     * Content types refused even when a caller lists them: each can carry
     * script that runs in our origin if the file is ever opened inline.
     */
    public const FORBIDDEN_TYPES = [
        'image/svg+xml',
        'text/html',
        'application/xhtml+xml',
        'text/xml',
        'application/xml',
        'text/javascript',
        'application/javascript',
        'application/x-javascript',
        'text/x-php',
        'application/x-php',
        'application/x-httpd-php',
        'text/x-shellscript',
        'application/x-sh',
    ];

    /**
     * Store an upload and return its path on the given disk (the public disk
     * unless a caller names CompanyStorage::PRIVATE_DISK for files that must
     * only be served through its own guarded route), relative to the
     * company prefix.
     *
     * @param  array<string, string>  $types  content type => our extension
     *
     * @throws ValidationException when the file is too large or not one of the types
     */
    public static function storeFile(
        UploadedFile $file,
        int $companyId,
        string $directory,
        array $types,
        int $maxKb,
        string $field,
        ?string $message = null,
        string $disk = 'public',
    ): string {
        static::assertUsableRule($directory, $types);

        $maxBytes = $maxKb * 1024;

        // The reported size first, so a huge upload is refused before it is
        // read into memory; the bytes are measured again below.
        $size = $file->getSize();

        if (! is_int($size) || $size > $maxBytes) {
            throw ValidationException::withMessages([
                $field => $message ?? __('support::company-files.errors.too-large', ['max' => (int) ceil($maxKb / 1024)]),
            ]);
        }

        $content = $file->get();

        if (is_string($content) && strlen($content) > $maxBytes) {
            throw ValidationException::withMessages([
                $field => $message ?? __('support::company-files.errors.too-large', ['max' => (int) ceil($maxKb / 1024)]),
            ]);
        }

        $mime = is_string($content) && $content !== '' ? (new finfo(FILEINFO_MIME_TYPE))->buffer($content) : false;

        if (! is_string($mime) || ! array_key_exists($mime, $types)) {
            throw ValidationException::withMessages([
                $field => $message ?? __('support::company-files.errors.type'),
            ]);
        }

        $path = CompanyStorage::run(
            $companyId,
            fn (): string|false => $file->storeAs($directory, Str::random(40).'.'.$types[$mime], $disk),
        );

        // Never hand back a path that would not be accepted again.
        if (! is_string($path) || ! static::isStoredPath($path, $directory, array_values($types))) {
            throw ValidationException::withMessages([
                $field => $message ?? __('support::company-files.errors.type'),
            ]);
        }

        return $path;
    }

    /**
     * One file directly in the folder with one of the given extensions:
     * never a sub-path, a traversal, another folder, or a name we did not
     * make.
     *
     * @param  array<int, string>  $extensions
     */
    public static function isStoredPath(mixed $path, string $directory, array $extensions): bool
    {
        $extensions = array_values(array_unique(array_filter(
            $extensions,
            fn (mixed $extension): bool => is_string($extension) && preg_match('/^[a-z0-9]{1,10}$/', $extension) === 1,
        )));

        if (! is_string($path) || $extensions === [] || ! static::isDirectory($directory)) {
            return false;
        }

        return preg_match(
            '#^'.preg_quote($directory, '#').'/[A-Za-z0-9]{40}\.('.implode('|', $extensions).')$#',
            $path,
        ) === 1;
    }

    public static function urlFor(int $companyId, ?string $path): ?string
    {
        return filled($path) ? CompanyStorage::url($companyId, (string) $path) : null;
    }

    /**
     * A caller's mistake, not a user's: a folder that could climb out of the
     * company prefix, or a type list that admits something a browser runs.
     * Refused loudly so it is fixed in code, never stored.
     *
     * @param  array<string, string>  $types
     */
    protected static function assertUsableRule(string $directory, array $types): void
    {
        if (! static::isDirectory($directory)) {
            throw new InvalidArgumentException('A company file folder must be plain lower-case segments.');
        }

        if ($types === []) {
            throw new InvalidArgumentException('A company file needs at least one allowed type.');
        }

        foreach ($types as $mime => $extension) {
            if (in_array(strtolower((string) $mime), static::FORBIDDEN_TYPES, true)
                || ! is_string($extension)
                || preg_match('/^[a-z0-9]{1,10}$/', $extension) !== 1
                || in_array($extension, ['svg', 'svgz', 'html', 'htm', 'xhtml', 'xml', 'js', 'mjs', 'php', 'phtml', 'phar', 'sh'], true)) {
                throw new InvalidArgumentException('A company file type may not be one a browser runs.');
            }
        }
    }

    protected static function isDirectory(string $directory): bool
    {
        return preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)*$#', $directory) === 1;
    }
}
