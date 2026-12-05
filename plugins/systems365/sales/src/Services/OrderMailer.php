<?php

namespace Systems365\Sale\Services;

use Exception;
use Systems365\Partner\Models\Partner;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Mail\SaleOrderCancelQuotation;
use Systems365\Sale\Mail\SaleOrderQuotation;
use Systems365\Sale\Models\Order;
use Systems365\Support\Services\EmailService;

class OrderMailer
{
    public function sendQuotation(Order $record, array $data): array
    {
        $sent = [];

        $failed = [];

        // The order's company decides who may receive it, whoever is acting.
        foreach (Partner::recipientsForCompany((array) $data['partners'], $record->company_id) as $partner) {
            if (empty($partner->email)) {
                $failed[$partner->name] = 'No email address';

                continue;
            }

            try {
                $this->deliverQuotation($record, $partner, $data);

                $sent[] = $partner->name;
            } catch (Exception $exception) {
                $failed[$partner->name] = 'Email service error: '.$exception->getMessage();
            }
        }

        if ($sent !== [] && $record->state === OrderState::DRAFT) {
            $record->state = OrderState::SENT;

            $record->save();
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    protected function deliverQuotation(Order $record, Partner $partner, array $data): void
    {
        $view = 'sales::mails.sale-order-quotation';

        $payload = $this->payload($record, $partner, $data, $record->state->getLabel());

        app(EmailService::class)->send(
            mailClass: SaleOrderQuotation::class,
            view: $view,
            payload: $payload,
            attachments: [[
                'path' => $data['file'],
                'name' => basename($data['file']),
            ]],
            companyId: (int) $record->company_id,
        );

        $message = $record->addMessage([
            'from' => ['company' => current_company()->toArray()],
            'body' => view($view, compact('payload'))->render(),
            'type' => 'comment',
        ]);

        $record->addAttachments([$data['file']], ['message_id' => $message->id]);
    }

    public function sendCancellation(Order $record, array $data): void
    {
        $view = 'sales::mails.sale-order-cancel-quotation';

        foreach (Partner::recipientsForCompany((array) $data['partners'], $record->company_id) as $partner) {
            $payload = $this->payload($record, $partner, $data, 'Quotation');

            app(EmailService::class)->send(
                mailClass: SaleOrderCancelQuotation::class,
                view: $view,
                payload: $payload,
                companyId: (int) $record->company_id,
            );

            $record->addMessage([
                'from' => ['company' => current_company()->toArray()],
                'body' => view($view, compact('payload'))->render(),
                'type' => 'comment',
            ]);
        }
    }

    protected function payload(Order $record, ?Partner $partner, array $data, string $modelName): array
    {
        return [
            'record_name' => $record->name,
            'model_name'  => $modelName,
            'subject'     => $data['subject'],
            'description' => $data['description'],
            'to'          => [
                'address' => $partner?->email,
                'name'    => $partner?->name,
            ],
        ];
    }
}
