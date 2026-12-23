<?php

namespace Systems365\Support\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Letterhead;
use Systems365\Support\Policies\LetterPolicy;
use Systems365\Support\Support\CompanyLetterhead;

/**
 * The only writer of a company's letterhead (HiTrace, user 2026-12-24).
 *
 * Asks LetterPolicy again in the named company (the super-admin
 * Gate::before skips policies, and a Livewire call can be forged), with
 * membership first through ChecksCompanyPermission. A value equal to the
 * company record is stored empty, so the letterhead keeps following the
 * company record until someone really changes that line.
 */
class LetterheadWriter
{
    public function __construct(protected LetterPolicy $policy) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(int $companyId, array $data, ?User $actor = null): Letterhead
    {
        $actor ??= Auth::guard('web')->user();

        if (! $actor instanceof User || ! $this->policy->updateLetterheadIn($actor, $companyId)) {
            throw new AuthorizationException(__('support::letters.refused'));
        }

        $values = $this->clean($data);
        $defaults = CompanyLetterhead::defaults($companyId);

        foreach ($values as $field => $value) {
            if ($value !== null && $value === $defaults[$field]) {
                $values[$field] = null;
            }
        }

        // Not a company-scoped model, so no model hook reaches the read-only
        // guard: ask it here, as every query-only company write does (CR-10).
        CompanyWrites::assertAllowed($companyId);

        $letterhead = Letterhead::query()->where('company_id', $companyId)->first() ?? new Letterhead;
        $letterhead->fill($values);
        $letterhead->forceFill(['company_id' => $companyId, 'updated_by_id' => $actor->getKey()]);
        $letterhead->save();

        return $letterhead;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, ?string>
     */
    protected function clean(array $data): array
    {
        $limits = [
            'company_name' => 255, 'tagline' => 255, 'address' => 1000, 'phone' => 100, 'email' => 255,
            'website'      => 255, 'registration' => 1000, 'footer' => 1000,
        ];

        $values = [];

        foreach ($limits as $field => $max) {
            $value = trim((string) ($data[$field] ?? ''));
            $values[$field] = $value === '' ? null : mb_substr($value, 0, $max);
        }

        // The colour goes into a style rule when printed: only #rrggbb.
        $color = trim((string) ($data['accent_color'] ?? ''));

        if ($color !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $color) !== 1) {
            throw ValidationException::withMessages(['accent_color' => __('support::letters.letterhead.bad-color')]);
        }

        $values['accent_color'] = $color === '' ? null : strtolower($color);

        $position = (string) ($data['logo_position'] ?? 'left');
        $values['logo_position'] = in_array($position, CompanyLetterhead::LOGO_POSITIONS, true) ? $position : 'left';

        if ($values['email'] !== null && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages(['email' => __('support::letters.letterhead.bad-email')]);
        }

        return $values;
    }
}
