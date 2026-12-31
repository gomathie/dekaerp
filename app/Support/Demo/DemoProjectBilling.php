<?php

namespace App\Support\Demo;

use Systems365\Account\Enums\InvoicePolicy;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Product as AccountProduct;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\Timesheet;
use Systems365\Sale\Enums\AdvancedPayment;
use Systems365\Sale\Facades\SaleOrder as SaleOrderFacade;
use Systems365\Sale\Models\Order;

/** Invoice the configured demo projects' recorded hours through Sales. */
class DemoProjectBilling
{
    public function run(DemoPopulator $demo): string
    {
        $companyId = (int) $demo->company()->id;

        foreach (['projects', 'timesheets', 'sales', 'invoices'] as $plugin) {
            if (! $demo->installedPlugin($plugin) || ! PluginEntitlement::enabledForCompany($plugin, $companyId)) {
                return "skipped: {$plugin} is not available for this company.";
            }
        }

        $config = $demo->profile()->extras()['project_billing'] ?? null;
        if (! $config) {
            return 'skipped: this profile has no project billing.';
        }

        $product = $demo->product($config['product']);
        $tax = app(DemoTaxes::class)->find($demo);
        $invoicePolicy = $product ? AccountProduct::withoutGlobalScopes()->whereKey($product->id)->value('invoice_policy') : null;

        if (! $product || ! $tax || $invoicePolicy !== InvoicePolicy::ORDER->value) {
            throw new \RuntimeException('A service product invoiced on ordered quantities and the profile sale tax are required.');
        }

        $paymentCode = $demo->profile()->extras()['payment_way']['code'] ?? null;
        if ($paymentCode && ! $demo->journal(JournalType::BANK, $paymentCode)) {
            throw new \RuntimeException('Run the accounting section to create the configured payment way.');
        }

        $created = 0;

        foreach ($demo->profile()->extras()['projects'] ?? [] as $index => $projectData) {
            $project = Project::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $projectData['name'])
                ->where('description', '[DEMO] '.$projectData['description'])->first();
            $customerName = $demo->profile()->customers()[$projectData['customer']][0] ?? null;
            $customer = $customerName ? $demo->contact($customerName) : null;

            if (! $project || ! $customer || (int) $project->partner_id !== (int) $customer->id) {
                throw new \RuntimeException('Run the projects section before billing.');
            }

            $reference = DemoPopulator::REF.'HOURS-'.$project->id;
            if (Order::withoutGlobalScopes()->where('company_id', $companyId)->where('client_order_ref', $reference)->exists()) {
                continue;
            }

            $timesheets = Timesheet::withoutGlobalScopes()->where('company_id', $companyId)->where('project_id', $project->id)->orderBy('id')->get();
            if ($timesheets->count() !== count($projectData['tasks']) || $timesheets->contains(fn (Timesheet $sheet): bool => (int) $sheet->partner_id !== (int) $project->partner_id || (float) $sheet->unit_amount <= 0)) {
                throw new \RuntimeException('The project needs positive hours for its own customer before billing.');
            }

            foreach ($projectData['tasks'] as $taskData) {
                if ($timesheets->filter(fn (Timesheet $sheet): bool => $sheet->name === $taskData['title'].' work' && (float) $sheet->unit_amount === (float) $taskData['hours'])->count() !== 1) {
                    throw new \RuntimeException('The project timesheets no longer match the demo plan.');
                }
            }

            $date = now()->subDays(50 - $index * 5)->setTime(10, 0);
            $sales = app(DemoSales::class);
            $order = $sales->demoOrder($demo, $customer, $date, $reference);

            foreach ($timesheets as $sheet) {
                $line = $sales->demoLine($demo, $order, $product->name, (float) $sheet->unit_amount, (float) $product->price);
                // The project module has no invoice relation; retain a
                // visible reference to each source timesheet on the line.
                $line->update(['name' => $sheet->name.' (timesheet #'.$sheet->id.')']);
                $line->taxes()->sync([$tax->id]);
            }

            $order = SaleOrderFacade::confirmSaleOrder(SaleOrderFacade::computeSaleOrder($order->refresh()));
            SaleOrderFacade::createInvoice($order->refresh(), ['advance_payment_method' => AdvancedPayment::DELIVERED->value]);
            $invoice = $order->refresh()->accountMoves()->orderByDesc('id')->firstOrFail();
            $invoice = AccountFacade::confirmMove($demo->backdate($invoice, $date));

            if ($index >= 2) {
                $demo->pay($invoice, (float) $invoice->refresh()->amount_total, $date->copy()->addDays(12), JournalType::BANK, $index === 3 ? $paymentCode : null);
            }

            $created++;
        }

        return $created === 0 ? 'skipped: project invoices already exist.' : "{$created} project invoice(s) issued from recorded hours.";
    }
}
