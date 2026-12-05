<?php

namespace Systems365\Support\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

class SetCompanyContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        // Refused here, not only hidden in the UI: the switch is a plain POST,
        // so anyone could send it by hand if the button were the only guard.
        return $user instanceof User
            && $user->is_active
            && app(CompanyContext::class)->canSwitchCompanies();
    }

    public function rules(): array
    {
        return [
            'action'      => ['nullable', Rule::in(['all', 'reset'])],
            'companies'   => [Rule::requiredIf(fn (): bool => ! in_array($this->input('action'), ['all', 'reset'], true)), 'array', 'min:1'],
            'companies.*' => ['integer', 'distinct'],
            'current'     => ['nullable', 'integer'],
        ];
    }
}
