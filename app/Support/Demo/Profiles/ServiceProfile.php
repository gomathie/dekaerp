<?php

namespace App\Support\Demo\Profiles;

/** Sample data for a Nairobi advisory practice. All contacts are fictitious. */
class ServiceProfile extends AbstractDemoProfile
{
    public function key(): string
    {
        return 'service';
    }

    public function loginName(): string
    {
        return 'demo-service';
    }

    public function emailDomain(): string
    {
        return 'meru.example.com';
    }

    public function sections(): array
    {
        return ['grants', 'user', 'accounting', 'taxes', 'contacts', 'products', 'purchases', 'hr', 'procedures', 'projects', 'projectbilling', 'bank', 'recurring', 'timeoff', 'letters', 'followups'];
    }

    public function customers(): array
    {
        return [
            ['Mwangaza Grove Ventures', 'Westlands, Nairobi', '+254 700 555 101'],
            ['Nyota Ridge Enterprises', 'Upper Hill, Nairobi', '+254 700 555 102'],
            ['Kijani Crest Holdings', 'Kilimani, Nairobi', '+254 700 555 103'],
            ['Tulia Valley Ventures', 'Westlands, Nairobi', '+254 700 555 104'],
        ];
    }

    public function suppliers(): array
    {
        return [
            ['Nuru Grove Office Supplies', 'Kilimani, Nairobi', '+254 700 555 201'],
            ['Pendo Ridge Services', 'Upper Hill, Nairobi', '+254 700 555 202'],
        ];
    }

    public function products(): array
    {
        return [
            ['Advisory consulting hour', 'Advisory', 8500.0, 0.0, 0, true],
            ['Monthly advisory retainer', 'Advisory', 120000.0, 0.0, 0, true],
        ];
    }

    public function employees(): array
    {
        return [
            ['Wanjiku Mwangi', 'Managing Director', 'Management'],
            ['Otieno Kamau', 'Advisory Director', 'Advisory'],
            ['Akinyi Njoroge', 'Senior Consultant', 'Advisory'],
            ['Njeri Omondi', 'Consultant', 'Advisory'],
            ['Wekesa Chebet', 'Consultant', 'Advisory'],
            ['Achieng Kilonzo', 'Analyst', 'Advisory'],
            ['Mutiso Wambui', 'Analyst', 'Advisory'],
            ['Kemunto Kiptoo', 'Finance Manager', 'Finance'],
            ['Barasa Muthoni', 'Office Manager', 'Operations'],
            ['Atieno Maina', 'People Officer', 'Operations'],
        ];
    }

    public function expenses(): array
    {
        return [['Office rent', 95000], ['Internet services', 12500], ['Client workshop supplies', 18500], ['Local transport', 7200]];
    }

    public function extras(): array
    {
        return [
            'company_requirements'   => ['name' => 'MERU ADVISORY LTD', 'account_type' => 'commercial', 'country' => 'KE', 'currency' => 'KES'],
            'exclusive_admin_login'  => true,
            'allocate_request_year'  => true,
            'expense_receipts'       => true,
            'sale_tax'               => ['name' => 'DEMO Kenya VAT 16%', 'rate' => 16],
            'invoice_on_order'       => ['Advisory consulting hour'],
            'product_units'          => ['Advisory consulting hour' => 'Hours'],
            'project_billing'        => ['product' => 'Advisory consulting hour'],
            'payment_way'            => ['name' => 'M-Pesa', 'code' => 'MPESA'],
            'employee_phone_format'  => '+254 700 55 %04d',
            'legacy_people_examples' => false,
            'leave_descriptions'     => ['family visit', 'annual leave', 'medical appointment', 'client workshop week', 'clinic appointment'],
            'projects'               => [
                ['name' => 'Market strategy review', 'customer' => 0, 'stage' => 'In progress', 'description' => 'Review market opportunities and growth options.', 'tasks' => [
                    ['title' => 'Stakeholder interviews', 'stage' => 'Complete', 'state' => 'done', 'hours' => 12],
                    ['title' => 'Prepare strategy recommendations', 'stage' => 'In progress', 'state' => 'in_progress', 'hours' => 20],
                ]],
                ['name' => 'Financial reporting improvement', 'customer' => 1, 'stage' => 'In progress', 'description' => 'Review reporting practices and propose improvements.', 'tasks' => [
                    ['title' => 'Assess current reporting', 'stage' => 'Complete', 'state' => 'done', 'hours' => 10],
                    ['title' => 'Develop reporting plan', 'stage' => 'In progress', 'state' => 'in_progress', 'hours' => 16],
                ]],
                ['name' => 'Operational planning', 'customer' => 2, 'stage' => 'Planning', 'description' => 'Develop an operational plan with the client team.', 'tasks' => [
                    ['title' => 'Map operations', 'stage' => 'In progress', 'state' => 'in_progress', 'hours' => 8],
                    ['title' => 'Review priorities', 'stage' => 'In progress', 'state' => 'in_progress', 'hours' => 6],
                ]],
                ['name' => 'Governance workshop', 'customer' => 3, 'stage' => 'Complete', 'description' => 'Prepare and deliver a governance workshop.', 'tasks' => [
                    ['title' => 'Prepare workshop materials', 'stage' => 'Complete', 'state' => 'done', 'hours' => 8],
                    ['title' => 'Deliver workshop', 'stage' => 'Complete', 'state' => 'done', 'hours' => 6],
                ]],
            ],
            'recurring' => [
                ['name' => 'Monthly strategy advisory retainer', 'customer' => 0, 'narration' => 'Monthly strategic advisory services.', 'line' => 'Strategy advisory retainer', 'amount' => 120000],
                ['name' => 'Monthly finance advisory retainer', 'customer' => 2, 'narration' => 'Monthly financial advisory services.', 'line' => 'Finance advisory retainer', 'amount' => 95000],
            ],
            'letters' => [
                'letterhead' => ['tagline' => 'Practical advice for growing organisations', 'accent_color' => '#0e7490', 'logo_position' => 'left', 'footer' => 'MERU ADVISORY LTD - Nairobi, Kenya'],
                'items'      => [
                    ['type' => 'letter', 'subject' => 'Engagement letter - strategy review', 'customer' => 0, 'address' => 'Westlands, Nairobi, Kenya', 'days_ago' => 75, 'body' => "Dear client,\n\nWe are pleased to confirm our engagement to review your business strategy and prepare practical recommendations. Our hourly rate is KES 8,500 plus applicable VAT; the initial estimate is 32 hours.\n\nPlease sign and return this letter before work begins.\n\nYours sincerely,"],
                    ['type' => 'letter', 'subject' => 'Engagement letter - finance review', 'customer' => 1, 'address' => 'Upper Hill, Nairobi, Kenya', 'days_ago' => 75, 'body' => "Dear client,\n\nWe are pleased to confirm our engagement to review your financial reporting and provide an improvement plan. Our hourly rate is KES 8,500 plus applicable VAT; the initial estimate is 26 hours.\n\nPlease sign and return this letter before work begins.\n\nYours sincerely,"],
                ],
            ],
        ];
    }

    public function procedures(): array
    {
        return [
            ['title' => 'Start a client engagement', 'summary' => 'Agree the scope before work begins.', 'folder' => 'Client work', 'steps' => [
                ['Confirm the scope', 'Agree the deliverables and timeline with the client.'],
                ['Issue the engagement letter', 'Obtain the signed letter before starting work.'],
                ['Open the project', 'Record the tasks and assign the team.'],
            ]],
            ['title' => 'Review advisory deliverables', 'summary' => 'Review work before sending it to a client.', 'folder' => 'Client work', 'steps' => [
                ['Review the draft', 'Check the evidence and recommendations.'],
                ['Approve delivery', 'Have the engagement lead approve the final version.'],
            ]],
        ];
    }
}
