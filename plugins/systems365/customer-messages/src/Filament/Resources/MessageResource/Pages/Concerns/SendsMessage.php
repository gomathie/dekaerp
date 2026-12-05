<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages\Concerns;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Schemas\MessageForm;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Services\MessageAudience;
use Systems365\CustomerMessage\Services\MessageSender;

/**
 * Send / Schedule and "Send me a test", shared by the create and edit pages.
 */
trait SendsMessage
{
    protected static string $sendLang = 'customer-messages::messages.send';

    /**
     * Confirmation is always asked: the count, and the spam warning when
     * SMS goes to more than one customer (user, 2026-12-05).
     */
    protected function configureSendAction(Action $action): Action
    {
        return $action
            ->label(fn (): string => $this->wantsLater()
                ? __(static::$sendLang.'.schedule')
                : __(static::$sendLang.'.send-now'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedPaperAirplane)
            ->modalHeading(fn (): string => $this->wantsLater()
                ? __(static::$sendLang.'.confirm-schedule')
                : __(static::$sendLang.'.confirm-send'))
            ->modalDescription(fn (): string => $this->confirmationText())
            ->modalSubmitActionLabel(fn (): string => $this->wantsLater()
                ? __(static::$sendLang.'.schedule')
                : __(static::$sendLang.'.send-now'));
    }

    protected function testAction(): Action
    {
        return Action::make('sendTest')
            ->label(__(static::$sendLang.'.test'))
            ->tooltip(__(static::$sendLang.'.test-tooltip'))
            ->icon(Heroicon::OutlinedBeaker)
            ->iconButton()
            ->color('gray')
            ->modalHeading(__(static::$sendLang.'.test'))
            ->modalDescription(__(static::$sendLang.'.test-description'))
            ->modalSubmitActionLabel(__(static::$sendLang.'.test-submit'))
            ->schema(fn (): array => ($this->data['send_sms'] ?? false) ? [
                TextInput::make('phone')
                    ->label(__(static::$sendLang.'.test-phone'))
                    ->tel()
                    ->required(),
            ] : [])
            ->action(function (array $data): void {
                try {
                    $result = app(MessageSender::class)->sendTest($this->messageFromForm(), auth()->user(), $data['phone'] ?? null);
                } catch (ValidationException $exception) {
                    $this->notifyRefused(collect($exception->errors())->flatten()->first());

                    return;
                } catch (AuthorizationException $exception) {
                    $this->notifyRefused($exception->getMessage());

                    return;
                }

                $failed = in_array(false, $result, true);

                Notification::make()
                    ->{$failed ? 'warning' : 'success'}()
                    ->title($failed ? __(static::$sendLang.'.test-failed') : __(static::$sendLang.'.test-sent'))
                    ->send();
            });
    }

    /**
     * Schedule the saved message. A refusal undoes the save (the caller
     * halts with rollback), so nothing half-sent is left behind.
     */
    protected function scheduleSaved(Message $message): bool
    {
        try {
            app(MessageSender::class)->schedule($message, $this->sendAtFromForm(), auth()->user());
        } catch (ValidationException $exception) {
            $this->notifyRefused(collect($exception->errors())->flatten()->first());

            return false;
        } catch (AuthorizationException $exception) {
            $this->notifyRefused($exception->getMessage());

            return false;
        }

        Notification::make()
            ->success()
            ->title($this->wantsLater() ? __(static::$sendLang.'.scheduled') : __(static::$sendLang.'.sending'))
            ->send();

        return true;
    }

    protected function wantsLater(): bool
    {
        return ($this->data['when'] ?? 'now') === 'later';
    }

    protected function sendAtFromForm(): ?Carbon
    {
        if (! $this->wantsLater() || blank($this->data['send_at'] ?? null)) {
            return null;
        }

        return Carbon::parse($this->data['send_at']);
    }

    /**
     * An unsaved copy of what is on the form, for the test send and the
     * counts. The company is the record's, else the current one.
     */
    protected function messageFromForm(): Message
    {
        $record = $this->record ?? null;

        $message = new Message(collect($this->data)->only([
            'title', 'send_sms', 'send_email', 'audience', 'tag_id', 'partner_ids', 'subject', 'body', 'is_important',
        ])->all());

        $message->company_id = MessageForm::companyId($record instanceof Message ? $record : null);

        return $message;
    }

    protected function confirmationText(): string
    {
        $message = $this->messageFromForm();
        $lines = [];

        if ($message->company_id) {
            $counts = app(MessageAudience::class)->counts(
                (int) $message->company_id,
                $message->audience,
                $message->tag_id ? (int) $message->tag_id : null,
                (array) $message->partner_ids,
            );

            $reached = $message->is_important ? $counts['customers'] : $counts['customers'] - $counts['opted_out'];

            $lines[] = trans_choice(static::$sendLang.'.confirm-count', $reached, ['count' => $reached]);
        }

        if ($message->send_sms && $message->audience !== Audience::One) {
            $lines[] = __('customer-messages::messages.form.sms-warning.body');
        }

        if ($message->is_important) {
            $lines[] = __('customer-messages::messages.form.important-warning.body');
        }

        return implode("\n\n", $lines);
    }

    protected function notifyRefused(?string $reason): void
    {
        Notification::make()
            ->danger()
            ->title(__(static::$sendLang.'.refused'))
            ->body($reason)
            ->persistent()
            ->send();
    }
}
