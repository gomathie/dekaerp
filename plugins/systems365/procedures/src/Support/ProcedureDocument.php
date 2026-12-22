<?php

namespace Systems365\Procedure\Support;

use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\StepPhoto;
use Systems365\Procedure\Models\Tag;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Product\Models\Product;

/**
 * What a screen shows of a procedure, in one shape, from either source
 * (plan 12 Task 5, D-SOP-4):
 *
 * - fromVersion(): a published version's snapshot, which is what every
 *   reader sees. Never the draft columns: an editor may be halfway through
 *   a change that is not ready, or not meant for everyone yet.
 * - fromDraft(): the draft columns, for an editor's preview only. The
 *   caller decides who may see it (ReadProcedure checks mayEdit).
 *
 * Every value is plain text; the views escape it. Rows are read past the
 * global scopes by the procedure's own key and filtered by its company, so
 * a staff member working in another of their companies sees the same thing
 * (CompanyScope must not hide a step), and nothing of another company is
 * ever read.
 *
 * @phpstan-type Doc array{
 *     title: string, summary: ?string, difficulty: ?Difficulty, minutes: ?int,
 *     tools: ?string, safety_note: ?string, tags: list<string>,
 *     products: list<string>,
 *     steps: list<array{number: int, title: string, lines: list<string>, command: ?string,
 *         photos: list<array{path: string, caption: ?string}>}>
 * }
 */
class ProcedureDocument
{
    /**
     * @return Doc
     */
    public static function fromVersion(Version $version, Procedure $procedure): array
    {
        $snapshot = (array) $version->snapshot;

        $steps = [];

        foreach (array_values((array) ($snapshot['steps'] ?? [])) as $index => $step) {
            $steps[] = static::step($index + 1, (array) $step);
        }

        return [
            'title'       => (string) ($snapshot['title'] ?? ''),
            'summary'     => static::text($snapshot['summary'] ?? null),
            'difficulty'  => Difficulty::tryFrom((string) ($snapshot['difficulty'] ?? '')),
            'minutes'     => isset($snapshot['minutes']) ? (int) $snapshot['minutes'] : null,
            'tools'       => static::text($snapshot['tools'] ?? null),
            'safety_note' => static::text($snapshot['safety_note'] ?? null),
            'tags'        => array_values(array_map('strval', array_filter((array) ($snapshot['tags'] ?? []), 'is_scalar'))),
            'products'    => static::productNames((array) ($snapshot['product_ids'] ?? []), (int) $procedure->company_id),
            'steps'       => $steps,
        ];
    }

    /**
     * @return Doc
     */
    public static function fromDraft(Procedure $procedure): array
    {
        $stepRows = Step::withoutGlobalScopes()
            ->where('procedure_id', $procedure->getKey())
            ->where('company_id', $procedure->company_id)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $photos = StepPhoto::withoutGlobalScopes()
            ->whereIn('step_id', $stepRows->modelKeys())
            ->where('company_id', $procedure->company_id)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->groupBy('step_id');

        $steps = [];

        foreach ($stepRows->values() as $index => $row) {
            $steps[] = static::step($index + 1, [
                'id'      => $row->getKey(),
                'title'   => $row->title,
                'body'    => $row->body,
                'command' => $row->command,
                'photos'  => ($photos->get($row->getKey()) ?? collect())
                    ->map(fn (StepPhoto $photo): array => ['path' => $photo->path, 'caption' => $photo->caption])
                    ->all(),
            ]);
        }

        $tags = Tag::withoutGlobalScopes()
            ->where('company_id', $procedure->company_id)
            ->whereIn('id', fn ($query) => $query->select('tag_id')
                ->from('procedures_procedure_tag')
                ->where('procedure_id', $procedure->getKey()))
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $productIds = $procedure->products()->withoutGlobalScopes()->pluck('products_products.id')->all();

        return [
            'title'       => (string) $procedure->title,
            'summary'     => static::text($procedure->summary),
            'difficulty'  => $procedure->difficulty,
            'minutes'     => $procedure->minutes,
            'tools'       => static::text($procedure->tools),
            'safety_note' => static::text($procedure->safety_note),
            'tags'        => array_values($tags),
            'products'    => static::productNames($productIds, (int) $procedure->company_id),
            'steps'       => $steps,
        ];
    }

    /**
     * A body is written one instruction per line (D-SOP-3: "text lines");
     * the screens show each as a list item.
     *
     * @return list<string>
     */
    public static function lines(?string $body): array
    {
        $lines = preg_split('/\R/u', (string) $body) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));
    }

    /**
     * The lines as the screens draw them: two or more lines in a row that
     * hold " | " are a table (a Doc's table arrives that way, 2026-12-22),
     * its first row the heading; every other line stays a list item. One
     * rule for the read page and the phone's HTML. Cells stay plain text.
     *
     * @param  list<string>  $lines
     * @return list<array{type: 'lines', lines: list<string>}|array{type: 'table', rows: list<list<string>>}>
     */
    public static function blocks(array $lines): array
    {
        $blocks = [];
        $run = [];

        $flush = function () use (&$blocks, &$run): void {
            if (count($run) >= 2) {
                $width = max(array_map('count', $run));
                $blocks[] = ['type' => 'table', 'rows' => array_map(fn (array $row): array => array_pad($row, $width, ''), $run)];
            } elseif ($run !== []) {
                static::addLine($blocks, implode(' | ', $run[0]));
            }

            $run = [];
        };

        foreach ($lines as $line) {
            if (str_contains($line, ' | ') || str_starts_with($line, '| ') || str_ends_with($line, ' |')) {
                $run[] = array_map('trim', explode('|', trim($line, ' |')));

                continue;
            }

            $flush();
            static::addLine($blocks, $line);
        }

        $flush();

        return $blocks;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    protected static function addLine(array &$blocks, string $line): void
    {
        $last = array_key_last($blocks);

        if ($last !== null && $blocks[$last]['type'] === 'lines') {
            $blocks[$last]['lines'][] = $line;
        } else {
            $blocks[] = ['type' => 'lines', 'lines' => [$line]];
        }
    }

    /**
     * @param  array<string, mixed>  $step
     * @return array{number: int, id: ?int, title: string, lines: list<string>, command: ?string, photos: list<array{path: string, caption: ?string}>}
     */
    protected static function step(int $number, array $step): array
    {
        $photos = [];

        foreach ((array) ($step['photos'] ?? []) as $photo) {
            $path = is_array($photo) ? ($photo['path'] ?? null) : null;

            // Only a path ProcedureFiles wrote is ever turned into a link.
            if (! is_string($path) || ! ProcedureFiles::isPath($path, ProcedureFiles::PHOTO)) {
                continue;
            }

            $photos[] = ['path' => $path, 'caption' => static::text($photo['caption'] ?? null)];
        }

        $command = $step['command'] ?? null;

        return [
            'number'  => $number,
            // The step row this was made from, only to attach a field note
            // (Task 7); FieldNotes re-checks it belongs to the procedure.
            'id'      => is_numeric($step['id'] ?? null) ? (int) $step['id'] : null,
            'title'   => (string) ($step['title'] ?? ''),
            'lines'   => static::lines(is_string($step['body'] ?? null) ? $step['body'] : null),
            // Kept exactly as typed, spaces included: it is copied into a
            // device or a terminal (D-SOP-3).
            'command' => is_string($command) && trim($command) !== '' ? $command : null,
            'photos'  => $photos,
        ];
    }

    /**
     * Names of the products, only the procedure's company's or shared ones
     * (D-SOP-6), in the order of the ids.
     *
     * @param  array<int, mixed>  $ids
     * @return list<string>
     */
    protected static function productNames(array $ids, int $companyId): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($ids, 'is_numeric'))));

        if ($ids === []) {
            return [];
        }

        $names = Product::withoutGlobalScopes()
            ->whereIn('id', $ids)
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->pluck('name', 'id');

        return array_values(array_filter(array_map(fn (int $id): ?string => isset($names[$id]) ? (string) $names[$id] : null, $ids)));
    }

    protected static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
