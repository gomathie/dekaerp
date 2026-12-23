<?php

namespace Systems365\Support\Services;

use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Models\Letter;
use Systems365\Support\Policies\LetterPolicy;

/**
 * The only writer of letters and letter templates (2026-12-23).
 *
 * Why a service: the super-admin Gate::before skips policies and a Livewire
 * call can be forged, so the access rule is asked again here, from
 * LetterPolicy directly, in the letter's own company. A template picked for
 * a letter must be a template of that same company; another company's id is
 * refused, never followed. A letter gets its number here, once, inside the
 * transaction: LTR-<two-digit year><counter>, per company.
 */
class LetterWriter
{
    public const SEQUENCE_CODE = 'support.letter';

    public function __construct(protected LetterPolicy $policy) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, bool $isTemplate, ?int $companyId = null, ?User $actor = null): Letter
    {
        $actor ??= $this->actor();
        $companyId ??= current_company_id();

        // The type decides which rights apply (agreements and legal are gated
        // apart, 2026-12-24), so it is read before anything is written.
        if ($companyId === null || ! $this->policy->createIn($actor, $companyId, LetterType::tryFrom((string) ($data['type'] ?? '')))) {
            throw new AuthorizationException(__('support::letters.refused'));
        }

        $data = $this->clean($data, $companyId, $isTemplate, $actor);

        return DB::transaction(function () use ($data, $isTemplate, $companyId, $actor): Letter {
            $letter = new Letter($data);
            $letter->forceFill([
                'company_id'  => $companyId,
                'is_template' => $isTemplate,
                'creator_id'  => $actor->getKey(),
            ]);

            if (! $isTemplate) {
                $letter->letter_date ??= Carbon::today();
                $letter->forceFill(['number' => $this->nextNumber($companyId, $letter->letter_date)]);
            }

            $letter->save();

            return $letter;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Letter $letter, array $data, ?User $actor = null): Letter
    {
        $actor ??= $this->actor();

        // Both kinds' rights when the type changes: turning a letter into an
        // agreement (or back) must not move a document past the gate.
        $newType = LetterType::tryFrom((string) ($data['type'] ?? '')) ?? $letter->type;

        if (! $this->policy->update($actor, $letter) || ($newType !== null && ! $this->policy->updateAs($actor, $letter, $newType))) {
            throw new AuthorizationException(__('support::letters.refused'));
        }

        $letter->fill($this->clean($data, (int) $letter->company_id, (bool) $letter->is_template, $actor));
        $letter->save();

        return $letter;
    }

    public function delete(Letter $letter, ?User $actor = null): void
    {
        $actor ??= $this->actor();

        if (! $this->policy->delete($actor, $letter)) {
            throw new AuthorizationException(__('support::letters.refused'));
        }

        $letter->delete();
    }

    /**
     * The company's templates, read past the scopes by an explicit company:
     * the form offers only these, and create() accepts only these.
     *
     * @return array<int, string>
     */
    public static function templateOptions(?int $companyId, ?User $user = null): array
    {
        if ($companyId === null) {
            return [];
        }

        return static::templatesQuery($companyId, $user)
            ->orderBy('subject')
            ->pluck('subject', 'id')
            ->all();
    }

    public static function template(int $templateId, ?int $companyId, ?User $user = null): ?Letter
    {
        if ($companyId === null) {
            return null;
        }

        return static::templatesQuery($companyId, $user)->find($templateId);
    }

    /**
     * The company's templates the person may see: an agreement template is
     * gated like an agreement, so a letters-only clerk is neither offered one
     * nor allowed to start from one by id.
     */
    protected static function templatesQuery(int $companyId, ?User $user): Builder
    {
        $user ??= Auth::guard('web')->user();
        $policy = app(LetterPolicy::class);
        $agreements = LetterType::agreementValues();

        return Letter::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_template', true)
            ->when(! $user instanceof User, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($user instanceof User && ! $policy->mayListKind($user, $companyId, true), fn (Builder $query) => $query->whereNotIn('type', $agreements))
            ->when($user instanceof User && ! $policy->mayListKind($user, $companyId, false), fn (Builder $query) => $query->whereIn('type', $agreements));
    }

    protected function nextNumber(int $companyId, CarbonInterface $date): string
    {
        $defaults = ['name' => 'Letters', ...SequenceService::modernFormat('LTR')];

        // ensure() first: next() alone falls back to a counter shared by all
        // companies, and letters are numbered per company.
        SequenceService::ensure(self::SEQUENCE_CODE, $companyId, $defaults);

        return SequenceService::next(self::SEQUENCE_CODE, $companyId, $defaults, $date);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function clean(array $data, int $companyId, bool $isTemplate, User $actor): array
    {
        $type = LetterType::tryFrom((string) ($data['type'] ?? ''));
        $subject = trim((string) ($data['subject'] ?? ''));

        if ($type === null || $subject === '') {
            throw ValidationException::withMessages([
                $type === null ? 'type' : 'subject' => __('support::letters.incomplete'),
            ]);
        }

        $templateId = filled($data['template_id'] ?? null) ? (int) $data['template_id'] : null;

        if ($isTemplate) {
            $templateId = null;
        } elseif ($templateId !== null && static::template($templateId, $companyId, $actor) === null) {
            throw ValidationException::withMessages(['template_id' => __('support::letters.template-not-found')]);
        }

        return [
            'type'              => $type->value,
            'subject'           => mb_substr($subject, 0, 255),
            'recipient_name'    => $isTemplate ? null : $this->text($data['recipient_name'] ?? null, 255),
            'recipient_address' => $isTemplate ? null : $this->text($data['recipient_address'] ?? null, 2000),
            'letter_date'       => $isTemplate ? null : ($data['letter_date'] ?? null),
            'body'              => $this->text($data['body'] ?? null, 20000),
            'template_id'       => $templateId,
        ];
    }

    protected function text(mixed $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    protected function actor(): User
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            throw new AuthorizationException(__('support::letters.refused'));
        }

        return $user;
    }
}
