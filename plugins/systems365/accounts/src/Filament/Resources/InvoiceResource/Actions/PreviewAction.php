<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use InvalidArgumentException;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Account\Support\MoveDocument;
use Systems365\Support\Traits\PDFHandler;

class PreviewAction extends Action
{
    use PDFHandler;

    protected string $template = '';

    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.preview';
    }

    public function getTemplate(): string
    {
        if ($this->template === '' && ($record = $this->getRecord()) instanceof Move) {
            return static::templateFor($record);
        }

        return (string) $this->template;
    }

    /**
     * The printed layout for a document's own type, for the list's quick
     * look, where one action serves invoices and credit notes alike.
     */
    public static function templateFor(Move $record): string
    {
        return match ($record->move_type) {
            MoveType::OUT_REFUND => 'accounts::credit-note/actions/preview.index',
            MoveType::IN_INVOICE => 'accounts::bill/actions/preview.index',
            MoveType::IN_REFUND  => 'accounts::refund/actions/preview.index',
            default              => 'accounts::invoice/actions/preview.index',
        };
    }

    public function setTemplate(string $template): static
    {
        if (! view()->exists($template)) {
            throw new InvalidArgumentException("The view [{$template}] does not exist.");
        }

        $this->template = $template;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::filament/resources/invoice/actions/preview.title'))
            ->color('gray')
            ->visible(fn (Move $record) => $record->state == MoveState::POSTED)
            ->icon('heroicon-o-viewfinder-circle')
            ->modalHeading(__('accounts::filament/resources/invoice/actions/preview.modal.title'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('accounts::filament/resources/invoice/actions/preview.modal.action.close.title'))
            ->modalContent(fn (Move $record) => view($this->getTemplate(), ['record' => $record]))
            ->modalFooterActions(function (Action $action): array {
                return [
                    $action->getModalCancelAction(),
                    Action::make('print')
                        ->label(__('accounts::filament/resources/invoice/actions/preview.modal.action.print.title'))
                        ->icon('heroicon-o-printer')
                        ->color('primary')
                        // Streamed straight to the browser, named after the document
                        // (TRACE365, 2026-11-23). It used to be saved to the public disk
                        // as invoice-<day>.pdf, so two documents printed the same day
                        // overwrote each other and the file stayed there afterwards.
                        ->action(fn (Move $record) => $this->downloadPDF(
                            view($this->getTemplate(), ['record' => $record])->render(),
                            static::fileName($record),
                        )),
                ];
            });
    }

    /**
     * "invoice-INV-2026-00012": the kind and number, slashes made dashes so
     * the slug keeps them apart.
     */
    public static function fileName(Move $record): string
    {
        return MoveDocument::kind($record).'-'.str_replace(['/', '\\'], '-', (string) ($record->name ?: $record->getKey()));
    }
}
