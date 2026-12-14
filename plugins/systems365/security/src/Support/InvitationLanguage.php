<?php

namespace Systems365\Security\Support;

use Filament\Forms\Components\Select;
use Systems365\Security\Models\User;

/**
 * The language an invitation email is written in (U145, 2026-12-14), the one
 * rule for every invite path (Users list, company form, Add administrator,
 * Add user).
 *
 * The invitee has no account yet, so nobody else can choose for them: the
 * person inviting picks it, starting on the language the company's members
 * already use, else their own, else the application's. Only a supported
 * locale is ever stored or used; anything else falls back, so a forged value
 * cannot reach the translator or the sign-up link.
 */
class InvitationLanguage
{
    /**
     * @return array<string, string> locale => its own name ("Français")
     */
    public static function options(): array
    {
        return collect(config('app.supported_locales', []))
            ->map(fn (array $locale, string $code): string => (string) ($locale['native'] ?? $code))
            ->all();
    }

    public static function normalize(?string $language): ?string
    {
        return is_string($language) && array_key_exists($language, static::options()) ? $language : null;
    }

    /**
     * The starting choice: the language most of the company's other active
     * members use, else the inviter's, else the application default. The
     * inviter is left out of the count: staff who create a company are its
     * first member, and their language would otherwise decide for the client.
     */
    public static function defaultFor(?int $companyId, ?User $inviter = null): string
    {
        if ($companyId) {
            $common = User::withoutGlobalScopes()
                ->where('is_active', true)
                ->whereNotNull('language')
                ->when($inviter !== null, fn ($query) => $query->whereKeyNot($inviter->getKey()))
                ->whereHas('allowedCompanies', fn ($query) => $query->whereKey($companyId))
                ->selectRaw('language, count(*) as members')
                ->groupBy('language')
                ->orderByDesc('members')
                ->orderBy('language')
                ->pluck('language')
                ->first(fn ($language): bool => static::normalize($language) !== null);

            if ($common !== null) {
                return $common;
            }
        }

        return static::normalize($inviter?->language)
            ?? static::normalize(config('app.locale'))
            ?? 'en';
    }

    /**
     * The form field every invite path shows.
     *
     * @param  callable(): ?int  $companyId
     */
    public static function field(callable $companyId, string $name = 'language'): Select
    {
        return Select::make($name)
            ->label(__('security::invitation-language.label'))
            ->helperText(__('security::invitation-language.helper'))
            ->options(fn (): array => static::options())
            ->default(function () use ($companyId): string {
                $user = auth()->user();

                return static::defaultFor($companyId(), $user instanceof User ? $user : null);
            })
            ->selectablePlaceholder(false)
            ->required();
    }
}
