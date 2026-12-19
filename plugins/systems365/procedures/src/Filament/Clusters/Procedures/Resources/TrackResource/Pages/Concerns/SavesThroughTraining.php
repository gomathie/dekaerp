<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\Concerns;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Services\Training;
use Systems365\Security\Models\User;

/**
 * Tracks are saved only through Training::save() (plan 12 Task 8), which
 * repeats every guard and checks every id against the track's company.
 * This turns the form state into its shape and its refusals back into
 * messages on the right field.
 */
trait SavesThroughTraining
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function saveThroughTraining(?Track $record, array $data): Track
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $procedureIds = [];

        foreach (array_values($data['items'] ?? []) as $item) {
            if (filled($item['procedure_id'] ?? null)) {
                $procedureIds[] = (int) $item['procedure_id'];
            }
        }

        try {
            return app(Training::class)->save($record, [
                'name'          => (string) ($data['name'] ?? ''),
                'description'   => $data['description'] ?? null,
                'procedure_ids' => $procedureIds,
                'role_ids'      => array_map('intval', (array) ($data['role_ids'] ?? [])),
                'user_ids'      => array_map('intval', (array) ($data['user_ids'] ?? [])),
            ], $user);
        } catch (ValidationException $exception) {
            $messages = [];

            foreach ($exception->errors() as $key => $errors) {
                $messages['data.'.($key === 'procedure_ids' ? 'items' : $key)] = $errors;
            }

            throw ValidationException::withMessages($messages);
        } catch (AuthorizationException|ProceduresNotEnabledException) {
            throw ValidationException::withMessages([
                'data.name' => __('procedures::training.errors.not-allowed'),
            ]);
        }
    }
}
