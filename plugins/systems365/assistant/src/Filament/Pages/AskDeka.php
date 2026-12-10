<?php

namespace Systems365\Assistant\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Systems365\Assistant\Models\Conversation;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Security\Models\User;

/**
 * The person's own Ask DEKA conversations in the current company, opened in
 * the panel. Its Shield permission, page_assistant_ask_deka, is the
 * permission that lets a role use Ask DEKA at all (AQ3: given to every role
 * template; AssistantAccess::USE_PERMISSION).
 */
class AskDeka extends Page
{
    use HasPageShield;

    protected static ?string $slug = 'assistant';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'assistant::filament.pages.ask-deka';

    /**
     * Replaces HasPageShield's canAccess(); mayUse() checks the permission
     * (or administrator) itself, plus the grant and the company switch.
     */
    public static function canAccess(): bool
    {
        return AssistantAccess::mayUse(auth()->user(), AssistantAccess::currentCompanyId());
    }

    protected static function getPagePermission(): ?string
    {
        return AssistantAccess::USE_PERMISSION;
    }

    public function getTitle(): string
    {
        return __('assistant::assistant.conversations.title');
    }

    /**
     * @return Collection<int, Conversation>
     */
    public function conversations(): Collection
    {
        $user = auth()->user();
        $companyId = AssistantAccess::currentCompanyId();

        if (! $user instanceof User || ! $companyId) {
            return collect();
        }

        return Conversation::ownedBy((int) $user->getKey(), $companyId)
            ->orderByDesc('last_message_at')
            ->limit(100)
            ->get(['id', 'title', 'last_message_at']);
    }
}
