<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Systems365\Account\Enums\AutoPost;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Partner;
use Systems365\Account\Services\QuickPayment;
use Systems365\Account\Services\SaleCurrencyQuestion;
use Systems365\Support\Traits\PDFHandler;
use Throwable;

class PrintAndSendAction extends Action
{
    use PDFHandler;

    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.print-and-send';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::filament/resources/invoice/actions/print-and-send.title'))
            ->color('gray')
            // Not on a cancelled invoice (user, 2026-12-05): sending one tells
            // the customer they owe money they do not owe.
            ->visible(fn (Move $record): bool => $record->state == MoveState::POSTED
                || static::sendsDraft($record))
            ->modalDescription(fn (Move $record): ?string => $record->state === MoveState::DRAFT
                ? __('accounts::filament/resources/invoice/actions/print-and-send.confirms-draft')
                : null);

        $this->beforeFormFilled(function (Move $record, Action $action) {
            $action->fillForm([
                'files'       => $this->prepareInvoice($record),
                'partners'    => [$record->partner_id],
                'subject'     => __('accounts::filament/resources/invoice/actions/print-and-send.message.subject', [
                    'partner' => $record->partner?->name,
                    'number'  => $record->name,
                ]),
                'description' => static::defaultMessage($record),
            ]);
        });

        $this->schema(
            function (Schema $schema) {
                return $schema->components([
                    Select::make('partners')
                        ->options(Partner::all()->pluck('name', 'id'))
                        ->multiple()
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.partners'))
                        ->searchable()
                        ->preload(),
                    TextInput::make('subject')
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.subject'))
                        ->hiddenLabel(),
                    RichEditor::make('description')
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.description'))
                        ->hiddenLabel(),
                    FileUpload::make('files')
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.files'))
                        ->acceptedFileTypes([
                            'image/*',
                            'application/pdf',
                        ])
                        ->downloadable()
                        ->openable()
                        ->multiple()
                        ->disk('public')
                        ->hiddenLabel(),
                ]);
            }
        );

        $this->modalSubmitActionLabel(__('accounts::filament/resources/invoice/actions/print-and-send.modal.action.submit.title'));
        $this->modalIcon('heroicon-m-paper-airplane');
        $this->icon('heroicon-o-envelope');
        $this->action(function (Move $record, array $data): void {
            if ($record->state === MoveState::DRAFT) {
                $record = $this->confirmBeforeSending($record);

                // The PDF attached when the form opened was the draft
                // ("Draft", no number); send the confirmed one instead.
                $data['files'] = array_values(array_filter([$this->prepareInvoice($record)]));
            }

            AccountFacade::printAndSendMove($record, $data);
        });
        $this->modalSubmitAction(function ($action) {
            $action->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.action.submit.title'));
            $action->icon('heroicon-m-paper-airplane');
        });
    }

    /**
     * The message the form opens with (plan 10, item 4, 2026-11-25). It was
     * fixed English, signed "Administrator" whoever sent it, and said "for
     * account N/A" when the invoice had no bank account. Now: the sender's
     * language (the partner has no language of its own), signed with the
     * sending user's name and the company, and the bank sentence only when
     * an account is set. Every value is escaped: the text is HTML and a
     * contact or company name is user input.
     */
    public static function defaultMessage(Move $record): string
    {
        $lang = 'accounts::filament/resources/invoice/actions/print-and-send.message';
        $strong = fn (?string $value): string => '<strong>'.e((string) $value).'</strong>';

        $paragraphs = [
            __($lang.'.greeting', ['name' => e((string) $record->partner?->name)]),
            __($lang.'.body', [
                'number'  => $strong($record->name),
                'company' => $strong($record->company?->name),
                'amount'  => $strong(money($record->amount_total, $record->currency?->name)),
            ]),
        ];

        $account = collect([$record->partnerBank?->account_number, $record->partnerBank?->bank?->name])->filter()->join(', ');

        if ($account !== '') {
            $paragraphs[] = __($lang.'.bank', ['number' => $strong($record->name), 'account' => $strong($account)]);
        }

        $paragraphs[] = __($lang.'.questions');

        $signature = collect([auth()->user()?->name, $record->company?->name])->filter()->map(fn (string $line): string => e($line))->join('<br>');

        $paragraphs[] = '<strong>'.__($lang.'.regards').'</strong>'.($signature !== '' ? '<br>'.$signature : '');

        return collect($paragraphs)->map(fn (string $paragraph): string => '<p>'.$paragraph.'</p>')->join('');
    }

    /**
     * Sending a draft confirms it (TRACE365, user 2026-11-30: in Zoho, "Mark
     * as sent" takes an invoice out of draft). Only a customer invoice that
     * Confirm would post with one click: when Confirm has a question to ask
     * first (unused customer credit, a foreign-currency posting summary),
     * Send waits for that answer instead of skipping it.
     */
    public static function sendsDraft(Move $record): bool
    {
        return $record->state === MoveState::DRAFT
            && $record->move_type === MoveType::OUT_INVOICE
            && ($record->auto_post === AutoPost::NO || $record->date <= now())
            && QuickPayment::unusedCreditQuestion($record) === null
            && app(SaleCurrencyQuestion::class)->postingSummary($record) === null;
    }

    /**
     * The same confirmation Confirm runs (AccountFacade::confirmMove), with
     * its business checks. A refusal stops the send: nothing is emailed.
     */
    protected function confirmBeforeSending(Move $record): Move
    {
        try {
            return DB::transaction(function () use ($record): Move {
                $record->checked = $record->journal->auto_check_on_post;

                return AccountFacade::confirmMove($record);
            });
        } catch (Throwable $exception) {
            Notification::make()
                ->warning()
                ->title(__('accounts::filament/resources/invoice/actions/confirm-action.notification.error.title'))
                ->body($exception->getMessage())
                ->send();

            $this->halt();
        }
    }

    private function prepareInvoice(Move $record): ?string
    {
        // Named after the invoice plus a random part (TRACE365, 2026-11-23). It was
        // invoice-<day>.pdf, so two invoices e-mailed the same day shared one
        // file and the second customer could receive the first one's invoice.
        return $this->savePDF(
            view('accounts::invoice/actions/preview.index', compact('record'))->render(),
            PreviewAction::fileName($record).'-'.Str::lower(Str::random(8))
        );
    }
}
