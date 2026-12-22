<?php

namespace Systems365\Procedure\Support;

use Illuminate\Support\Facades\Storage;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Support\Support\CompanyStorage;

/**
 * A published procedure as one piece of HTML for the mobile app's reader,
 * which keeps it for reading without a connection (2026-12-19).
 *
 * It is built here from plain text: every value is escaped with e() and the
 * only tags are the ones written below, so nothing a person typed or
 * imported can reach the phone as markup. Step photos are put inside the
 * document as small JPEGs, because the app's reader loads nothing from the
 * network.
 */
class ProcedureHtml
{
    /** Longest side of a photo in the document, in pixels. */
    public const PHOTO_SIZE = 900;

    /** Photos after this one show as a line of text: a phone must not be sent 50 MB. */
    public const MAX_PHOTOS = 30;

    /** A larger picture is not opened: decoding needs about 4 bytes per pixel. */
    public const MAX_PIXELS = 25_000_000;

    /**
     * @param  array<string, mixed>  $document  from ProcedureDocument::fromVersion()
     */
    public static function body(array $document, int $companyId, ?string $locale = null): string
    {
        $label = fn (string $key): string => e(__('procedures::procedures.read.'.$key, [], $locale));
        $html = '';
        $photos = 0;

        if (filled($document['summary'])) {
            $html .= '<p>'.nl2br(e($document['summary'])).'</p>';
        }

        if (filled($document['safety_note'])) {
            $html .= '<blockquote><strong>'.$label('safety').'</strong> '.nl2br(e($document['safety_note'])).'</blockquote>';
        }

        if ($document['products'] !== []) {
            $html .= '<h2>'.$label('products').'</h2>'.static::list($document['products']);
        }

        if (filled($document['tools'])) {
            $html .= '<h2>'.$label('tools').'</h2><p>'.nl2br(e($document['tools'])).'</p>';
        }

        foreach ($document['steps'] as $step) {
            $html .= '<h2>'.((int) $step['number']).'. '.e($step['title']).'</h2>';

            foreach ($step['photos'] as $photo) {
                $source = ++$photos <= self::MAX_PHOTOS ? static::photo($companyId, $photo['path']) : null;
                $caption = filled($photo['caption']) ? e($photo['caption']) : null;

                if ($source !== null) {
                    $html .= '<figure><img src="'.$source.'" alt="'.($caption ?? e($step['title'])).'">'
                        .($caption ? '<figcaption>'.$caption.'</figcaption>' : '').'</figure>';
                } else {
                    $html .= '<p><em>'.$label('photo-on-web').($caption ? ' '.$caption : '').'</em></p>';
                }
            }

            foreach (ProcedureDocument::blocks($step['lines']) as $block) {
                $html .= $block['type'] === 'table' ? static::table($block['rows']) : static::list($block['lines']);
            }

            if (filled($step['command'])) {
                $html .= '<pre><code>'.e($step['command']).'</code></pre>';
            }
        }

        return $html;
    }

    /**
     * Every cell escaped; the first row is the heading.
     *
     * @param  list<list<string>>  $rows
     */
    protected static function table(array $rows): string
    {
        $cells = fn (array $row, string $tag): string => '<tr>'.implode('', array_map(fn (string $cell): string => '<'.$tag.'>'.e($cell).'</'.$tag.'>', $row)).'</tr>';

        return '<table><thead>'.$cells(array_shift($rows), 'th').'</thead><tbody>'
            .implode('', array_map(fn (array $row): string => $cells($row, 'td'), $rows)).'</tbody></table>';
    }

    /**
     * @param  list<string>  $lines
     */
    protected static function list(array $lines): string
    {
        return $lines === []
            ? ''
            : '<ul>'.implode('', array_map(fn (string $line): string => '<li>'.e($line).'</li>', $lines)).'</ul>';
    }

    /**
     * The stored photo as a small JPEG data address, or null when it is
     * missing, too large to open safely or not a picture. Re-drawing it also
     * drops what the camera wrote in the file, such as the place.
     */
    protected static function photo(int $companyId, string $path): ?string
    {
        if (! ProcedureFiles::isPath($path, ProcedureFiles::PHOTO)) {
            return null;
        }

        $bytes = CompanyStorage::run($companyId, fn (): ?string => Storage::disk('public')->get($path));
        $size = $bytes ? @getimagesizefromstring($bytes) : false;

        if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $image = @imagecreatefromstring($bytes);

        if (! $image) {
            return null;
        }

        $scale = min(1, self::PHOTO_SIZE / max($size[0], $size[1]));
        $width = max(1, (int) round($size[0] * $scale));
        $height = max(1, (int) round($size[1] * $scale));

        // On white: a transparent PNG would turn black as a JPEG.
        $small = imagecreatetruecolor($width, $height);
        imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
        imagecopyresampled($small, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
        unset($image);

        // A phone stores a portrait photo lying down with a note saying so;
        // the note is lost here, so the picture is turned.
        $turn = match (static::orientation($bytes, (string) $size['mime'])) {
            3       => 180,
            6       => -90,
            8       => 90,
            default => 0,
        };

        if ($turn !== 0) {
            $small = imagerotate($small, $turn, 0);
        }

        ob_start();
        imagejpeg($small, null, 72);

        return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
    }

    protected static function orientation(string $bytes, string $type): int
    {
        if ($type !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return 1;
        }

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $bytes);
        rewind($stream);
        $data = @exif_read_data($stream);
        fclose($stream);

        return (int) (is_array($data) ? ($data['Orientation'] ?? 1) : 1);
    }
}
