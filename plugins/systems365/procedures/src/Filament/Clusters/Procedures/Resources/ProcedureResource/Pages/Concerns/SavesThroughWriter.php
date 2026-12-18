<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages\Concerns;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Security\Models\User;

/**
 * The editor saves only through ProcedureWriter (plan 14 Task 2), which
 * repeats every guard. This turns the form state into the writer's shape
 * and its refusals back into messages on the right field.
 */
trait SavesThroughWriter
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function saveThroughWriter(?Procedure $record, array $data): Procedure
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        try {
            return app(ProcedureWriter::class)->save($record, $this->writerData($data), $user);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->formErrors($exception->errors()));
        } catch (AuthorizationException|ProceduresNotEnabledException) {
            throw ValidationException::withMessages([
                'data.folder_id' => __('procedures::procedures.writer.not-allowed'),
            ]);
        }
    }

    /**
     * Repeater items are keyed by Filament's item ids; the writer takes
     * plain lists in screen order. Tags, products and steps are always sent:
     * on an update the writer refuses a missing key rather than emptying it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function writerData(array $data): array
    {
        $steps = [];

        foreach (array_values($data['steps'] ?? []) as $step) {
            $photos = [];

            foreach (array_values($step['photos'] ?? []) as $photo) {
                $path = is_array($photo['path'] ?? null) ? (reset($photo['path']) ?: null) : ($photo['path'] ?? null);

                if (filled($path)) {
                    $photos[] = ['path' => (string) $path, 'caption' => $photo['caption'] ?? null];
                }
            }

            $steps[] = [
                'id'      => filled($step['id'] ?? null) ? (int) $step['id'] : null,
                'title'   => $step['title'] ?? '',
                'body'    => $step['body'] ?? null,
                'command' => $step['command'] ?? null,
                'photos'  => $photos,
            ];
        }

        return [
            'folder_id'        => $data['folder_id'] ?? null,
            'title'            => $data['title'] ?? '',
            'summary'          => $data['summary'] ?? null,
            'difficulty'       => $data['difficulty'] ?? null,
            'minutes'          => filled($data['minutes'] ?? null) ? (int) $data['minutes'] : null,
            'tools'            => $data['tools'] ?? null,
            'safety_note'      => $data['safety_note'] ?? null,
            'owner_id'         => filled($data['owner_id'] ?? null) ? (int) $data['owner_id'] : null,
            'check_every_days' => filled($data['check_every_days'] ?? null) ? (int) $data['check_every_days'] : null,
            'tags'             => array_values(array_filter((array) ($data['tags'] ?? []), 'filled')),
            'product_ids'      => array_values(array_map('intval', (array) ($data['product_ids'] ?? []))),
            'steps'            => $steps,
        ];
    }

    /**
     * "steps.2.photos.0.path" from the writer becomes the same field in the
     * form, whose repeater items are keyed by item id.
     *
     * @param  array<string, array<int, string>>  $errors
     * @return array<string, array<int, string>>
     */
    protected function formErrors(array $errors): array
    {
        $stepKeys = array_keys($this->data['steps'] ?? []);
        $mapped = [];

        foreach ($errors as $key => $messages) {
            if (preg_match('/^steps\.(\d+)(?:\.photos\.(\d+))?(\..+)?$/', $key, $match)) {
                $stepKey = $stepKeys[(int) $match[1]] ?? $match[1];
                $key = 'steps.'.$stepKey;

                if (($match[2] ?? '') !== '') {
                    $photoKeys = array_keys($this->data['steps'][$stepKey]['photos'] ?? []);
                    $key .= '.photos.'.($photoKeys[(int) $match[2]] ?? $match[2]);
                }

                $key .= $match[3] ?? '';
            }

            $mapped['data.'.$key] = $messages;
        }

        return $mapped;
    }
}
