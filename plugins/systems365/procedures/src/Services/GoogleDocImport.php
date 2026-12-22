<?php

namespace Systems365\Procedure\Services;

use finfo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Support\GoogleDocHtml;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyWrites;
use Throwable;
use ZipArchive;

/**
 * Drafts from a Google Doc saved as "Web page (.html, zipped)" (plan 12
 * Task 10, D-SOP-13).
 *
 * It only ever makes drafts, and only through ProcedureWriter, so every rule
 * on a procedure applies and a person checks each one before readers see it.
 * Photos go through ProcedureFiles::storePhoto(), which reads the type from
 * the bytes.
 *
 * The file comes from outside and is treated as hostile: it is never
 * unpacked to disk (entries are read by number into memory), a name that
 * climbs out of the archive refuses the whole file, and the unpacked size,
 * the number of entries and the size of the page are capped, so a small file
 * cannot grow until the server stops.
 *
 * @phpstan-type Planned array{title: string, summary: ?string, skipped: int,
 *     steps: list<array{title: string, body: ?string, images: list<int>}>}
 */
class GoogleDocImport
{
    public const MAX_ZIP_KB = 51200;

    public const MAX_UNPACKED_BYTES = 200 * 1024 * 1024;

    public const MAX_HTML_BYTES = 20 * 1024 * 1024;

    public const MAX_ENTRIES = 2000;

    public const MAX_PROCEDURES = 100;

    public const MAX_PHOTOS = 500;

    protected const MAX_TITLE = 255;

    protected const MAX_SUMMARY = 2000;

    protected const MAX_BODY = 20000;

    public function __construct(protected ProcedureWriter $writer) {}

    /**
     * What the file would become. Writes nothing. "skipped" counts pictures
     * that cannot be used (another type, or too large), so the person is told.
     *
     * @return list<array{title: string, steps: int, photos: int, skipped: int}>
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function preview(UploadedFile $zip, int $companyId, User $actor, bool $onePerFile = false): array
    {
        $this->assertMayImport($actor, $companyId);

        return $this->withArchive($zip, fn (ZipArchive $archive, array $entries): array => array_map(fn (array $planned): array => [
            'title'   => $planned['title'],
            'steps'   => count($planned['steps']),
            'photos'  => array_sum(array_map(fn (array $step): int => count($step['images']), $planned['steps'])),
            'skipped' => $planned['skipped'],
        ], $this->plan($archive, $entries, $zip, $onePerFile)));
    }

    /**
     * All drafts or none.
     *
     * @return list<Procedure>
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function import(UploadedFile $zip, Folder $folder, User $actor, bool $onePerFile = false): array
    {
        // Re-read by key and judged in its own company: the folder id came
        // from a form.
        $folder = $this->writer->folderFor($folder->getKey(), $actor);
        $companyId = (int) $folder->company_id;

        $this->assertMayImport($actor, $companyId);

        // Before any file is stored: a company that may not write must not
        // be left with photos nothing points to.
        CompanyWrites::assertAllowed($companyId);

        return $this->withArchive($zip, function (ZipArchive $archive, array $entries) use ($zip, $folder, $companyId, $actor, $onePerFile): array {
            $planned = $this->plan($archive, $entries, $zip, $onePerFile);
            $stored = [];

            try {
                $drafts = [];

                foreach ($planned as $procedure) {
                    $steps = [];

                    foreach ($procedure['steps'] as $step) {
                        $photos = [];

                        foreach ($step['images'] as $index) {
                            $stored[] = $path = $this->storePhoto($archive, $index, $companyId);
                            $photos[] = ['path' => $path, 'caption' => null];
                        }

                        $steps[] = ['title' => $step['title'], 'body' => $step['body'], 'photos' => $photos];
                    }

                    $drafts[] = [
                        'folder_id'  => $folder->getKey(),
                        'title'      => $procedure['title'],
                        'summary'    => $procedure['summary'],
                        'difficulty' => Difficulty::EASY,
                        'steps'      => $steps,
                    ];
                }

                return DB::transaction(fn (): array => array_map(
                    fn (array $draft): Procedure => $this->writer->save(null, $draft, $actor),
                    $drafts,
                ));
            } catch (Throwable $exception) {
                // The rows are rolled back; the photos stored for them would
                // stay, unreachable and counted as the company's storage.
                foreach ($stored as $path) {
                    ProcedureFiles::forgetPhoto($companyId, $path);
                }

                throw $exception;
            }
        });
    }

    /**
     * Repeated here because the super-admin Gate::before skips policies and
     * a Livewire call can be sent without the page.
     *
     * @throws AuthorizationException
     */
    protected function assertMayImport(User $actor, int $companyId): void
    {
        ProceduresAccess::ensureEnabled($companyId);

        if (! ProceduresAccess::mayCreate($actor, $companyId)) {
            throw new AuthorizationException(__('procedures::procedures.writer.not-allowed'));
        }
    }

    /**
     * Open the file, check every entry, and always close it.
     *
     * @template T
     *
     * @param  callable(ZipArchive, array<string, array{index: int, size: int}>): T  $use
     * @return T
     */
    protected function withArchive(UploadedFile $zip, callable $use): mixed
    {
        $size = $zip->getSize();

        if (! is_int($size) || $size > self::MAX_ZIP_KB * 1024) {
            $this->refuse('too-large', ['max' => self::MAX_ZIP_KB / 1024]);
        }

        $archive = new ZipArchive;

        if ($size === 0 || $archive->open((string) $zip->getRealPath(), ZipArchive::RDONLY) !== true) {
            $this->refuse('not-a-zip');
        }

        try {
            return $use($archive, $this->entries($archive));
        } finally {
            $archive->close();
        }
    }

    /**
     * Nothing is unpacked to disk, so a path outside the archive could not
     * write anything today; such a file is refused all the same, because it
     * was made to attack a reader and not by Google.
     *
     * @return array<string, array{index: int, size: int}>
     */
    protected function entries(ZipArchive $archive): array
    {
        if ($archive->numFiles > self::MAX_ENTRIES) {
            $this->refuse('unpacks-too-large');
        }

        $entries = [];
        $total = 0;

        for ($index = 0; $index < $archive->numFiles; $index++) {
            $stat = $archive->statIndex($index);
            $name = (string) ($stat['name'] ?? '');

            if ($stat === false
                || $name === ''
                || preg_match('/[\x00-\x1f\\\\]|^\/|^[A-Za-z]:/', $name) === 1
                || in_array('..', explode('/', $name), true)) {
                $this->refuse('unsafe');
            }

            $total += (int) $stat['size'];

            if ($total > self::MAX_UNPACKED_BYTES) {
                $this->refuse('unpacks-too-large');
            }

            if (! str_ends_with($name, '/')) {
                $entries[$name] = ['index' => $index, 'size' => (int) $stat['size']];
            }
        }

        return $entries;
    }

    /**
     * $onePerFile: each page is one procedure named after its file, its top
     * headings the steps. Google's exports keep no tab titles, so a Doc with
     * tabs is imported one file per tab (2026-12-22, HiTrace's Doc came out
     * as 4 procedures instead of 28).
     *
     * @param  array<string, array{index: int, size: int}>  $entries
     * @return list<Planned>
     */
    protected function plan(ZipArchive $archive, array $entries, UploadedFile $zip, bool $onePerFile = false): array
    {
        $pages = array_filter($entries, fn (string $name): bool => preg_match('/\.html?$/i', $name) === 1, ARRAY_FILTER_USE_KEY);

        if ($pages === []) {
            $this->refuse('no-html');
        }

        if (array_sum(array_column($pages, 'size')) > self::MAX_HTML_BYTES) {
            $this->refuse('unpacks-too-large');
        }

        ksort($pages, SORT_NATURAL);

        $planned = [];
        $photos = 0;
        $usable = [];

        foreach ($pages as $name => $page) {
            $html = $this->bytes($archive, $page['index'], self::MAX_HTML_BYTES);
            $fileTitle = $this->titleFrom(count($pages) === 1 ? (string) $zip->getClientOriginalName() : $name);
            $sections = $onePerFile ? GoogleDocHtml::whole($html, $fileTitle) : GoogleDocHtml::sections($html, $fileTitle);

            foreach ($sections as $section) {
                $skipped = 0;
                $steps = [];
                $summary = implode("\n", $section['intro']);

                // A long introduction does not fit the summary; it becomes
                // the first step rather than being cut.
                if (mb_strlen($summary) > self::MAX_SUMMARY) {
                    array_unshift($section['steps'], ['title' => __('procedures::google-docs.introduction'), 'lines' => $section['intro'], 'images' => []]);
                    $summary = '';
                }

                foreach ($section['steps'] as $step) {
                    $images = [];

                    foreach ($step['images'] as $source) {
                        $entry = $entries[$this->entryName($name, $source)] ?? null;

                        if ($entry && ($usable[$entry['index']] ??= $this->isUsablePhoto($archive, $entry))) {
                            $images[] = $entry['index'];
                        } else {
                            $skipped++;
                        }
                    }

                    $photos += count($images);
                    array_push($steps, ...$this->fitted($step['title'], $step['lines'], $images));
                }

                $title = $this->cut($section['title'], self::MAX_TITLE);

                if (count($steps) > ProcedureWriter::MAX_STEPS) {
                    $this->refuse('too-many-steps', ['title' => $title, 'max' => ProcedureWriter::MAX_STEPS]);
                }

                $planned[] = ['title' => $title, 'summary' => $summary === '' ? null : $summary, 'steps' => $steps, 'skipped' => $skipped];

                if (count($planned) > self::MAX_PROCEDURES || $photos > self::MAX_PHOTOS) {
                    $this->refuse('too-many', ['procedures' => self::MAX_PROCEDURES, 'photos' => self::MAX_PHOTOS]);
                }
            }
        }

        if ($planned === []) {
            $this->refuse('empty');
        }

        return $planned;
    }

    /**
     * One step, or several when the text or the photos are more than a step
     * holds: the rest goes to "Title (2)" instead of being lost.
     *
     * @param  list<string>  $lines
     * @param  list<int>  $images
     * @return list<array{title: string, body: ?string, images: list<int>}>
     */
    protected function fitted(string $title, array $lines, array $images): array
    {
        if (mb_strlen($title) > self::MAX_TITLE) {
            array_unshift($lines, $title);
            $title = $this->cut($title, self::MAX_TITLE);
        }

        $bodies = [''];

        foreach ($lines as $line) {
            foreach (mb_str_split($line, self::MAX_BODY) as $part) {
                $last = array_key_last($bodies);
                $joined = $bodies[$last] === '' ? $part : $bodies[$last]."\n".$part;

                if (mb_strlen($joined) > self::MAX_BODY) {
                    $bodies[] = $part;
                } else {
                    $bodies[$last] = $joined;
                }
            }
        }

        $photos = array_chunk($images, ProcedureWriter::MAX_PHOTOS_PER_STEP);
        $steps = [];

        for ($index = 0, $count = max(count($bodies), count($photos)); $index < $count; $index++) {
            $steps[] = [
                'title'  => $index === 0 ? $title : $this->cut($title, self::MAX_TITLE - 10).' ('.($index + 1).')',
                'body'   => ($bodies[$index] ?? '') === '' ? null : $bodies[$index],
                'images' => $photos[$index] ?? [],
            ];
        }

        return $steps;
    }

    protected function cut(string $text, int $length): string
    {
        return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length - 1)).'…' : $text;
    }

    /**
     * The archive entry a picture's address names, beside its page. An
     * address on the web ("https:", "//host", "data:") names none, so no
     * request is ever made for one.
     */
    protected function entryName(string $page, string $source): string
    {
        $source = rawurldecode($source);

        if ($source === '' || preg_match('/^([a-z][a-z0-9+.\-]*:|\/)/i', $source) === 1) {
            return '';
        }

        $directory = dirname($page);

        return ($directory === '.' ? '' : $directory.'/').preg_replace('/^\.\//', '', $source);
    }

    /**
     * The size and the leading bytes, so a picture storePhoto() would refuse
     * is counted as skipped instead of stopping the import.
     *
     * @param  array{index: int, size: int}  $entry
     */
    protected function isUsablePhoto(ZipArchive $archive, array $entry): bool
    {
        if ($entry['size'] === 0 || $entry['size'] > ProcedureFiles::PHOTO_MAX_KB * 1024) {
            return false;
        }

        $head = $archive->getFromIndex($entry['index'], 8192);

        return is_string($head)
            && $head !== ''
            && array_key_exists((string) (new finfo(FILEINFO_MIME_TYPE))->buffer($head), ProcedureFiles::PHOTO_TYPES);
    }

    protected function storePhoto(ZipArchive $archive, int $index, int $companyId): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sop-');

        if ($path === false) {
            $this->refuse('unreadable');
        }

        try {
            file_put_contents($path, $this->bytes($archive, $index, ProcedureFiles::PHOTO_MAX_KB * 1024));

            // "test" only tells PHP the file did not arrive as its own
            // upload; storePhoto() makes every check on the bytes.
            return ProcedureFiles::storePhoto(new UploadedFile($path, 'photo', test: true), $companyId);
        } finally {
            @unlink($path);
        }
    }

    /**
     * Never more than the cap, whatever size the archive claims.
     */
    protected function bytes(ZipArchive $archive, int $index, int $max): string
    {
        $bytes = $archive->getFromIndex($index, $max + 1);

        if (! is_string($bytes) || strlen($bytes) > $max) {
            $this->refuse('unreadable');
        }

        return $bytes;
    }

    /**
     * "My Doc.zip" names the document when it has no title of its own.
     */
    protected function titleFrom(string $name): string
    {
        $title = pathinfo(str_replace('\\', '/', mb_scrub($name, 'UTF-8')), PATHINFO_FILENAME);
        $title = trim((string) preg_replace('/[\x00-\x1f\x7f]+/u', ' ', $title));
        // "01 Requests.html": the number only orders the files.
        $title = trim((string) preg_replace('/^\d{1,3}[\s._-]+/u', '', $title)) ?: $title;

        return $title === '' ? __('procedures::google-docs.untitled') : $title;
    }

    /**
     * @param  array<string, mixed>  $replace
     *
     * @throws ValidationException
     */
    protected function refuse(string $reason, array $replace = []): never
    {
        throw ValidationException::withMessages(['file' => __('procedures::google-docs.errors.'.$reason, $replace)]);
    }
}
