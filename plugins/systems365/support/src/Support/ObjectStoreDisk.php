<?php

namespace Systems365\Support\Support;

use Illuminate\Filesystem\AwsS3V3Adapter;

/**
 * The tenant-s3 disk, without calls for folders.
 *
 * Why: object storage has no folders; a file's name creates its path. The
 * icon picker package still makes its folder, and the icon library checks it,
 * on every start of the application. In production that was about 12,000
 * storage calls and 4,000 "not found" answers a day, and several round trips
 * on every page (2026-12-20). A folder made here counts as existing for the
 * rest of the request, and storage is not asked.
 */
class ObjectStoreDisk extends AwsS3V3Adapter
{
    /**
     * @var array<string, true>
     */
    protected array $madeDirectories = [];

    public function makeDirectory($path)
    {
        $this->madeDirectories[trim((string) $path, '/')] = true;

        return true;
    }

    public function exists($path)
    {
        return isset($this->madeDirectories[trim((string) $path, '/')]) || parent::exists($path);
    }
}
