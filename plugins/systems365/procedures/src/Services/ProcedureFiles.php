<?php

namespace Systems365\Procedure\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Procedure\Models\Attachment;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Policies\ProcedurePolicy;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Support\CompanyFiles;
use Systems365\Support\Support\CompanyStorage;
use Throwable;

/**
 * Step photos and procedure attachments (plan 14 Task 3, D-SOP-10).
 *
 * The file rule is support's CompanyFiles: type read from the bytes, a
 * random name with our own extension, the record company's prefix, and a
 * stored path accepted back only in exactly that shape. This class adds
 * the Procedures folders, types and sizes, and the module check support
 * cannot make. Who may upload is the caller's check (an editor for step
 * photos and attachments, a reader for a field-note photo in Task 7).
 *
 * Attachments are always served as downloads, never inline: a file a user
 * uploaded must never render as a page of our domain. They are kept on the
 * private company disk (2026-12-18, Task 5 review): on the public disk the
 * /secure-storage route served them to any member of the company holding
 * the key, skipping the Procedures permission and the draft rule. Photos
 * stay on the public disk because pages show them inline.
 */
class ProcedureFiles
{
    public const PHOTO = 'photo';

    public const ATTACHMENT = 'attachment';

    /**
     * A field-note photo (Task 7, D-SOP-8). Kept on the private company
     * disk, not with step photos: a note is unreviewed and visible only to
     * its author and the company's editors, so no public key may reach it.
     */
    public const NOTE_PHOTO = 'note-photo';

    public const PHOTO_DIRECTORY = 'procedures/photos';

    public const ATTACHMENT_DIRECTORY = 'procedures/files';

    public const NOTE_PHOTO_DIRECTORY = 'procedures/notes';

    public const PHOTO_MAX_KB = 10240;

    public const ATTACHMENT_MAX_KB = 20480;

    /**
     * Attachments only. Read through this, never 'public'.
     */
    public const ATTACHMENT_DISK = CompanyStorage::PRIVATE_DISK;

    /**
     * @var array<string, string> content type => our extension
     */
    public const PHOTO_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * D-SOP-10. Settings files travel as .txt or .zip; HTML, SVG and
     * scripts are refused (CompanyFiles refuses them whatever is listed).
     *
     * @var array<string, string> content type => our extension
     */
    public const ATTACHMENT_TYPES = [
        'application/pdf'                                                         => 'pdf',
        'image/jpeg'                                                              => 'jpg',
        'image/png'                                                               => 'png',
        'image/webp'                                                              => 'webp',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'       => 'xlsx',
        'text/plain'                                                              => 'txt',
        'text/csv'                                                                => 'csv',
        'application/zip'                                                         => 'zip',
    ];

    /**
     * What a download is labelled as, from our own extension only (never the
     * uploader's word).
     *
     * @var array<string, string>
     */
    public const DOWNLOAD_TYPES = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'txt'  => 'text/plain',
        'csv'  => 'text/csv',
        'zip'  => 'application/zip',
    ];

    public static function storePhoto(UploadedFile $file, int $companyId): string
    {
        // A company without Procedures stores nothing, whoever acts.
        ProceduresAccess::ensureEnabled($companyId);

        return CompanyFiles::storeFile($file, $companyId, self::PHOTO_DIRECTORY, self::PHOTO_TYPES, self::PHOTO_MAX_KB, self::PHOTO);
    }

    public static function storeAttachment(UploadedFile $file, int $companyId): string
    {
        ProceduresAccess::ensureEnabled($companyId);

        return CompanyFiles::storeFile($file, $companyId, self::ATTACHMENT_DIRECTORY, static::attachmentTypesFor($file), self::ATTACHMENT_MAX_KB, self::ATTACHMENT, disk: self::ATTACHMENT_DISK);
    }

    /**
     * Photos only (jpg, png, webp), on the private disk; the caller checks
     * who may add a note.
     */
    public static function storeNotePhoto(UploadedFile $file, int $companyId): string
    {
        ProceduresAccess::ensureEnabled($companyId);

        return CompanyFiles::storeFile($file, $companyId, self::NOTE_PHOTO_DIRECTORY, self::PHOTO_TYPES, self::PHOTO_MAX_KB, self::PHOTO, disk: self::ATTACHMENT_DISK);
    }

    /**
     * A stored path of that kind, in exactly the shape written above. An
     * unknown kind is false: fail closed.
     */
    public static function isPath(mixed $path, string $kind): bool
    {
        return match ($kind) {
            self::PHOTO      => CompanyFiles::isStoredPath($path, self::PHOTO_DIRECTORY, array_values(self::PHOTO_TYPES)),
            self::ATTACHMENT => CompanyFiles::isStoredPath($path, self::ATTACHMENT_DIRECTORY, array_values(self::ATTACHMENT_TYPES)),
            self::NOTE_PHOTO => CompanyFiles::isStoredPath($path, self::NOTE_PHOTO_DIRECTORY, array_values(self::PHOTO_TYPES)),
            default          => false,
        };
    }

    /**
     * A note photo, shown inline (it is an image the content check let in,
     * labelled from our own extension) with nosniff and a sandboxing CSP so
     * the browser never treats the bytes as anything else. Who may see it is
     * the caller's check (FieldNotes::maySeePhoto); a missing file is a 404.
     */
    public static function notePhotoResponse(int $companyId, string $path): StreamedResponse
    {
        abort_unless(static::isPath($path, self::NOTE_PHOTO), 404);

        $stream = CompanyStorage::run($companyId, fn () => Storage::disk(self::ATTACHMENT_DISK)->readStream($path));

        abort_unless(is_resource($stream), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);

            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type'            => self::DOWNLOAD_TYPES[$extension] ?? 'application/octet-stream',
            'X-Content-Type-Options'  => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control'           => 'private, no-store',
        ]);
    }

    /**
     * Remove a stored note photo whose row was refused, so no file is left
     * that nothing points to.
     */
    public static function forgetNotePhoto(int $companyId, string $path): void
    {
        CompanyStorage::run($companyId, fn (): bool => Storage::disk(self::ATTACHMENT_DISK)->delete($path));
    }

    /**
     * Remove a stored step photo whose procedure was refused (the Google
     * Docs import stores photos before the rows that name them). Never for a
     * photo a saved procedure showed: a published version may still use it.
     */
    public static function forgetPhoto(int $companyId, string $path): void
    {
        if (static::isPath($path, self::PHOTO)) {
            CompanyStorage::run($companyId, fn (): bool => Storage::disk('public')->delete($path));
        }
    }

    /**
     * Whether a well-shaped photo path is a file stored for that company.
     * With the tenant disk the lookup runs under that company's prefix, so
     * another company's file is never found.
     */
    public static function photoExists(string $path, int $companyId): bool
    {
        return static::isPath($path, self::PHOTO)
            && (bool) CompanyStorage::run($companyId, fn (): bool => Storage::disk('public')->exists($path));
    }

    public static function urlFor(int $companyId, ?string $path): ?string
    {
        return CompanyFiles::urlFor($companyId, $path);
    }

    /**
     * Attach a file to a procedure. Every guard is repeated here, because the
     * super-admin Gate::before skips the policy: the company's grant, then an
     * editor of the procedure's own company (read past the scopes, never the
     * caller's copy).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public static function attach(Procedure $procedure, UploadedFile $file, User $actor): Attachment
    {
        $stored = Procedure::withoutGlobalScopes()->whereKey($procedure->getKey())->first();

        if (! $stored) {
            throw ValidationException::withMessages([
                'procedure' => __('procedures::procedures.writer.procedure-not-found'),
            ]);
        }

        $companyId = (int) $stored->company_id;

        ProceduresAccess::ensureEnabled($companyId);

        if (! ProceduresAccess::mayEdit($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::procedures.writer.not-allowed'));
        }

        $path = static::storeAttachment($file, $companyId);

        try {
            return DB::transaction(function () use ($stored, $file, $path, $actor): Attachment {
                $attachment = new Attachment([
                    'path'          => $path,
                    'original_name' => static::cleanName((string) $file->getClientOriginalName(), 255),
                    'size'          => (int) $file->getSize(),
                ]);

                $attachment->forceFill([
                    'procedure_id'   => $stored->getKey(),
                    'company_id'     => $stored->company_id,
                    'uploaded_by_id' => $actor->getKey(),
                ])->save();

                return $attachment;
            });
        } catch (Throwable $exception) {
            // The file is stored before the row (it must exist to be named),
            // so a refused insert (read-only company, a procedure deleted
            // meanwhile) would leave a file no row points to: unreachable,
            // never cleaned up, and still counted against the company's
            // storage. Remove it, then let the refusal through unchanged.
            CompanyStorage::run($companyId, fn (): bool => Storage::disk(self::ATTACHMENT_DISK)->delete($path));

            throw $exception;
        }
    }

    /**
     * The attachments of the procedure's newest published version (ids kept
     * in its snapshot at publish). Readers see and download only these: a
     * file an editor adds while preparing the next version stays out of
     * sight until it is published (Task 5 review, D-SOP-4). Empty when the
     * procedure was never published.
     *
     * @return list<int>
     */
    public static function publishedAttachmentIds(Procedure $procedure): array
    {
        $snapshot = (array) ($procedure->currentVersion()?->snapshot ?? []);

        return array_values(array_map('intval', (array) ($snapshot['attachment_ids'] ?? [])));
    }

    /**
     * The one rule for "may this person have this file", used by the
     * download route and the read page alike. The procedure is read past
     * the scopes by the attachment's own key and must be in the same
     * company; ProcedurePolicy::view() is asked directly (the super-admin
     * Gate::before would skip it). An editor of that company may have every
     * file of the draft; anyone else only a published version's files.
     */
    public static function mayDownload(User $user, Attachment $attachment): bool
    {
        $procedure = Procedure::withoutGlobalScopes()->whereKey($attachment->procedure_id)->first();

        if (! $procedure instanceof Procedure
            || (int) $procedure->company_id !== (int) $attachment->company_id
            || ! app(ProcedurePolicy::class)->view($user, $procedure)) {
            return false;
        }

        return ProceduresAccess::mayEdit($user, (int) $procedure->company_id)
            || in_array((int) $attachment->getKey(), static::publishedAttachmentIds($procedure), true);
    }

    /**
     * Always a download, never shown inline, labelled from our own extension,
     * with nosniff so a browser never guesses HTML from the bytes, and a
     * sandboxing CSP in case one is opened anyway. The stream is opened under
     * the attachment's company prefix; a missing file is a 404.
     */
    public static function downloadResponse(Attachment $attachment): StreamedResponse
    {
        $path = (string) $attachment->path;

        // The model refuses other shapes on save; checked again here because
        // this is what reaches the disk.
        abort_unless(static::isPath($path, self::ATTACHMENT), 404);

        $stream = CompanyStorage::run(
            (int) $attachment->company_id,
            fn () => Storage::disk(self::ATTACHMENT_DISK)->readStream($path),
        );

        abort_unless(is_resource($stream), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return response()->streamDownload(function () use ($stream): void {
            fpassthru($stream);

            if (is_resource($stream)) {
                fclose($stream);
            }
        }, static::downloadName($attachment), [
            'Content-Type'            => self::DOWNLOAD_TYPES[$extension] ?? 'application/octet-stream',
            'X-Content-Type-Options'  => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control'           => 'private, no-store',
        ], 'attachment');
    }

    /**
     * The uploader's name without any path, control or quoting character,
     * ending in our own extension: "../x.html" downloads as "x.txt" when its
     * bytes were text, so a name never makes a browser treat a file as
     * something else.
     */
    public static function downloadName(Attachment $attachment): string
    {
        $extension = strtolower(pathinfo((string) $attachment->path, PATHINFO_EXTENSION));
        $stem = pathinfo(static::cleanName((string) $attachment->original_name, 255), PATHINFO_FILENAME);
        // Leading and trailing dots and spaces only: a name of dots alone
        // ("..") must not survive as a stem.
        $stem = mb_substr(trim($stem, ' .'), 0, 100);

        return ($stem === '' ? 'attachment' : $stem).'.'.$extension;
    }

    /**
     * Office files are zip containers, and older content readers report them
     * as plain zip; a CSV often reads as plain text. The uploader's name only
     * chooses between harmless extensions for the same content type: it never
     * admits a type the content does not have.
     *
     * @return array<string, string>
     */
    protected static function attachmentTypesFor(UploadedFile $file): array
    {
        $types = self::ATTACHMENT_TYPES;
        $named = strtolower((string) pathinfo((string) $file->getClientOriginalName(), PATHINFO_EXTENSION));

        if (in_array($named, ['docx', 'xlsx', 'zip'], true)) {
            $types['application/zip'] = $named;
        }

        if ($named === 'csv') {
            $types['text/plain'] = 'csv';
        }

        return $types;
    }

    /**
     * The base name only, with path separators, control characters and
     * characters a header or a file system could misread replaced.
     */
    protected static function cleanName(string $name, int $limit): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
        $name = (string) preg_replace('/[^\p{L}\p{N} ._()\-]/u', '_', $name);
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return mb_substr($name, 0, $limit);
    }
}
