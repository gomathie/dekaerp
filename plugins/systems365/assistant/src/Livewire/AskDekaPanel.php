<?php

namespace Systems365\Assistant\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;
use Systems365\Assistant\Exceptions\AssistantRefusal;
use Systems365\Assistant\Models\Conversation;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Services\AssistantService;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Security\Models\User;

/**
 * The "Ask DEKA" button in the top bar and its side panel (a full-width
 * sheet on a phone).
 *
 * Nothing on this component is trusted: the conversation id is only a
 * pointer, and every read and write goes back through AssistantService or
 * Conversation::ownedBy() with the signed-in user and the current company.
 */
class AskDekaPanel extends Component
{
    public ?int $conversationId = null;

    public string $question = '';

    public ?string $notice = null;

    public function ask(?string $pageTitle = null): void
    {
        $this->notice = null;
        [$user, $companyId] = $this->actor();

        try {
            $result = app(AssistantService::class)->ask($user, $companyId, $this->question, $this->conversationId, $pageTitle);
        } catch (AssistantRefusal $refusal) {
            $this->notice = $refusal->sentence();

            if ($refusal->reason === 'not-found') {
                $this->conversationId = null;
            }

            return;
        }

        $this->conversationId = (int) $result['conversation']->getKey();
        $this->question = '';
    }

    public function suggest(int $index, ?string $pageTitle = null): void
    {
        $suggestion = $this->suggestions()[$index] ?? null;

        if ($suggestion === null) {
            return;
        }

        $this->question = $suggestion;
        $this->ask($pageTitle);
    }

    public function rate(int $messageId, bool $helpful): void
    {
        [$user, $companyId] = $this->actor();

        try {
            app(AssistantService::class)->rate($user, $companyId, $messageId, $helpful);
        } catch (AssistantRefusal $refusal) {
            $this->notice = $refusal->sentence();
        }
    }

    /**
     * Opens one of this person's conversations from the history page. The id
     * is only a pointer: render() reads it through Conversation::ownedBy(), so
     * another person's id shows nothing.
     *
     * The event can arrive without an id or with text (Sentry DEKAERP-2S: a
     * typed `int` parameter made the container fail and the page answered
     * 500). Anything that is not a positive whole number is ignored.
     */
    #[On('ask-deka-open')]
    public function openConversation(mixed $conversation = null): void
    {
        $conversation = filter_var($conversation, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($conversation === false) {
            return;
        }

        $this->conversationId = $conversation;
        $this->notice = null;

        $this->dispatch('open-modal', id: 'ask-deka');
    }

    public function newConversation(): void
    {
        $this->conversationId = null;
        $this->question = '';
        $this->notice = null;
    }

    public function clearHistory(): void
    {
        [$user, $companyId] = $this->actor();

        app(AssistantService::class)->clearHistory($user, $companyId);

        $this->newConversation();
        $this->notice = __('assistant::assistant.panel.history-cleared');
    }

    /**
     * @return array<int, string>
     */
    public function suggestions(): array
    {
        return array_values((array) __('assistant::assistant.suggestions'));
    }

    public function render(): View
    {
        return view('assistant::livewire.ask-deka-panel', [
            'messages'    => $this->messages(),
            'suggestions' => $this->suggestions(),
            'paused'      => AssistantAccess::isPaused(),
        ]);
    }

    /**
     * @return Collection<int, Message>
     */
    protected function messages(): Collection
    {
        if ($this->conversationId === null) {
            return collect();
        }

        $user = auth()->user();
        $companyId = AssistantAccess::currentCompanyId();

        if (! $user instanceof User || ! $companyId) {
            return collect();
        }

        $conversation = Conversation::ownedBy((int) $user->getKey(), $companyId)->whereKey($this->conversationId)->first();

        return $conversation ? $conversation->messages()->get() : collect();
    }

    /**
     * @return array{0: User, 1: int}
     */
    protected function actor(): array
    {
        $user = auth()->user();
        $companyId = AssistantAccess::currentCompanyId();

        abort_unless($user instanceof User && $companyId, 403);

        return [$user, $companyId];
    }
}
