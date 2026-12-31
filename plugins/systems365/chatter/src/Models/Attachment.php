<?php

namespace Systems365\Chatter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Support\CompanyStorage;
use Systems365\Support\Traits\BelongsToCompany;

class Attachment extends Model
{
    use BelongsToCompany;

    protected $table = 'chatter_attachments';

    protected $fillable = [
        'company_id',
        'creator_id',
        'message_id',
        'file_size',
        'name',
        'messageable',
        'file_path',
        'original_file_name',
        'mime_type',
    ];

    protected $appends = ['url'];

    public function messageable()
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Why (UF-049a, upstream #1948): the plain disk address let any member of
     * the company open the file without the right to view its record. Every
     * link now goes through the route that asks the record's view policy.
     */
    public function getUrlAttribute(): ?string
    {
        return $this->getKey() === null ? null : route('chatter.attachment', ['attachment' => $this->getKey()]);
    }

    /**
     * Folders the chatter uploads attachments to (file, message and log
     * actions). Only a path in one of them, with no traversal, is served.
     */
    public const FOLDERS = ['chats-attachments/', 'messages-attachments/', 'log-attachments/'];

    /**
     * Image types shown in the chatter's thumbnails. Anything else, SVG
     * included, goes out as application/octet-stream.
     */
    protected const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    /**
     * Whether a path below the company prefix is a stored chatter attachment
     * (used by /secure-storage to refuse it, CompanyStorage registry).
     */
    public static function isStoredAttachmentPath(string $relativePath): bool
    {
        return Str::startsWith($relativePath, self::FOLDERS)
            && static::withoutGlobalScopes()->where('file_path', $relativePath)->exists();
    }

    /**
     * Why (UF-049a, upstream #1948): only someone who may view the record the
     * file is attached to may open it. The record is read past the scopes by
     * key, its company (and the file's) must be one the person may work in,
     * and its view policy is asked directly: the super-admin Gate::before
     * skips policies, and a record with no policy is refused.
     */
    public function mayBeDownloadedBy(?User $user): bool
    {
        if (! $user instanceof User || blank($this->messageable_type) || blank($this->messageable_id)) {
            return false;
        }

        $class = Relation::getMorphedModel($this->messageable_type) ?? $this->messageable_type;

        if (! is_string($class) || ! is_a($class, Model::class, true)) {
            return false;
        }

        $record = $class::withoutGlobalScopes()->whereKey($this->messageable_id)->first();

        if (! $record instanceof Model) {
            return false;
        }

        $allowed = app(CompanyContext::class)->allowedIds();

        foreach ([$this->company_id, $record->getAttribute('company_id')] as $companyId) {
            if ($companyId !== null && ! in_array((int) $companyId, $allowed, true)) {
                return false;
            }
        }

        $policy = Gate::getPolicyFor($record);

        return is_object($policy) && method_exists($policy, 'view') && (bool) $policy->view($user, $record);
    }

    /**
     * Always a download, never inline, with nosniff and a sandboxing CSP, read
     * under the file's own company prefix. A missing file is a 404.
     */
    public function downloadResponse(): StreamedResponse
    {
        $path = (string) $this->file_path;

        abort_unless(Str::startsWith($path, self::FOLDERS) && ! str_contains($path, '..'), 404);

        $read = fn () => Storage::disk('public')->readStream($path);

        $stream = $this->company_id ? CompanyStorage::run((int) $this->company_id, $read) : $read();

        abort_unless(is_resource($stream), 404);

        $type = in_array($this->mime_type, self::IMAGE_TYPES, true) ? $this->mime_type : 'application/octet-stream';

        return response()->streamDownload(function () use ($stream): void {
            fpassthru($stream);

            if (is_resource($stream)) {
                fclose($stream);
            }
        }, $this->downloadName(), [
            'Content-Type'            => $type,
            'X-Content-Type-Options'  => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control'           => 'private, no-store',
        ], 'attachment');
    }

    /**
     * The uploader's name without any path, control or quoting character.
     */
    public function downloadName(): string
    {
        $name = basename(str_replace('\\', '/', (string) ($this->original_file_name ?: $this->file_path)));
        $name = trim((string) preg_replace('/[^\pL\pN ._-]+/u', '_', $name), ' .');

        return $name === '' ? 'attachment' : mb_substr($name, 0, 150);
    }

    public function message()
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    public static function boot()
    {
        parent::boot();

        static::creating(function ($attachment) {
            $attachment->creator_id ??= Auth::id();
        });

        static::deleted(function ($attachment) {
            $filePath = $attachment->file_path;

            if (
                $filePath
                && Storage::disk('public')->exists($filePath)
            ) {
                Storage::disk('public')->delete($filePath);
            }
        });
    }
}
