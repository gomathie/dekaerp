<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Carbon;
use Laravel\Ai\Tools\Request;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Ai\Tools\ApiReferenceTool;
use Systems365\Assistant\Ai\Tools\DrawChart;
use Systems365\Assistant\Ai\Tools\FindPage;
use Systems365\Assistant\Ai\Tools\LateTransfers;
use Systems365\Assistant\Ai\Tools\OverdueInvoices;
use Systems365\Assistant\Ai\Tools\PurchasesToReceive;
use Systems365\Assistant\Ai\Tools\ReadArticle;
use Systems365\Assistant\Ai\Tools\SearchGuide;
use Systems365\Assistant\Ai\Tools\ShowSteps;
use Systems365\Assistant\Ai\Tools\TopTen;
use Systems365\Assistant\Filament\Pages\ManageSettings;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Support\AnswerLearning;
use Systems365\Assistant\Support\AnswerRenderer;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Filament\Widgets\TopCustomersTable;
use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Support\Enums\GuideAudience;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\GuideLibrary;

require_once __DIR__.'/../Helpers/AssistantHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/DashboardFixtureHelper.php';

beforeEach(function (): void {
    AssistantHelper::install();
    FilamentHelper::bootAdminPanel();
});

function assistantToolNames(DekaAgent $agent): array
{
    return collect($agent->tools())->map(fn (object $tool): string => $tool::class)->all();
}

it('does not read an administrator article to a clerk', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    $library = app(GuideLibrary::class);
    $adminCategory = collect($library->categories())
        ->first(fn (array $category): bool => $library->audienceOf($category) === GuideAudience::Admin);

    expect($adminCategory)->not->toBeNull();

    $adminArticleId = (string) $adminCategory['items'][0]['id'];
    $context = new ToolContext($clerk, $company->id, false);

    $answer = (string) (new ReadArticle($context))->handle(new Request(['id' => $adminArticleId]));

    expect($answer)->toBe('There is no article with this id that this person may read.')
        ->and($context->sources())->toBe([])
        ->and(collect(SearchGuide::rank((string) $adminCategory['items'][0]['title']))->pluck('id')->all())
        ->not->toContain($adminArticleId);
});

it('reads a user article and records it as the source', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    $library = app(GuideLibrary::class);
    $article = $library->visible()[0]['items'][0];
    $context = new ToolContext($clerk, $company->id, false);

    $answer = (string) (new ReadArticle($context))->handle(new Request(['id' => (string) $article['id']]));

    expect($answer)->toContain('Title: ')
        ->and($context->sources())->toHaveCount(1)
        ->and($context->sources()[0]['url'])->toContain('article='.urlencode((string) $article['id']));
});

it('reads the whole body of an article the guide keeps as HTML, not only its summary', function (): void {
    // Production, 2026-12-15: most articles (Payments among them) keep their
    // body in htmlContent; reading only summary and steps, Deka AI said it
    // could not give the steps.
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    $found = app(GuideLibrary::class)->article('invoice-customers-payments');

    expect($found)->not->toBeNull()
        ->and($found['article']['steps'] ?? [])->toBe([]);

    $answer = (string) (new ReadArticle(new ToolContext($clerk, $company->id, false)))
        ->handle(new Request(['id' => 'invoice-customers-payments']));

    expect($answer)->toContain('Heading: Record a payment from the invoice')
        ->toContain('Record payment')
        ->not->toContain('<h2')
        ->not->toContain('href=')
        ->and(mb_strlen($answer))->toBeGreaterThan(mb_strlen((string) $found['article']['summary']) + 500);
});

it('finds a page inside a cluster of the person\'s menu, and only one they may open', function (): void {
    // Production, 2026-12-15: the menu held a cluster as one entry, so Deka AI
    // told a Super Admin there was no Payments page. The Deka AI settings page
    // sits inside the Settings cluster the same way.
    $company = AssistantHelper::enable(AssistantHelper::company());

    AssistantHelper::user($company, ['page_assistant_ask_deka', AssistantAccess::SETTINGS_PERMISSION]);

    $page = collect(FindPage::menu())->firstWhere('url', ManageSettings::getUrl());

    expect($page)->not->toBeNull()
        ->and($page['label'])->toBe(ManageSettings::getNavigationLabel())
        ->and($page['group'])->toContain('›');

    AssistantHelper::user($company);

    expect(collect(FindPage::menu())->pluck('url')->all())->not->toContain(ManageSettings::getUrl());
});

it('finds the sales forecasts article when someone asks to project their sales', function (): void {
    // Production, 2026-12-15: "project my sales for the rest of the year" got
    // "DEKA has no forecasting feature in the guide". Deka AI does not project
    // figures itself; the guide now points to the Sales by product forecasts.
    $company = AssistantHelper::enable(AssistantHelper::company());
    AssistantHelper::user($company);

    expect(collect(SearchGuide::rank('project my sales forecast'))->pluck('id')->take(3)->all())
        ->toContain('sales-forecasts');

    $answer = (string) (new ReadArticle(new ToolContext(auth()->user(), $company->id, false)))
        ->handle(new Request(['id' => 'sales-forecasts']));

    expect($answer)->toContain('Heading: Set your own forecast')
        ->toContain('Sales → Reporting → Sales by product');
});

it('finds the vehicle bookings article when someone asks how to book and pick up a vehicle', function (): void {
    // Production, 2026-12-16 (demo check, U150): "How do I book a company
    // vehicle and pick it up?" got "the guide does not describe the steps".
    $company = AssistantHelper::enable(AssistantHelper::company());
    AssistantHelper::user($company);

    expect(collect(SearchGuide::rank('book a company vehicle and pick it up'))->pluck('id')->take(3)->all())
        ->toContain('fleet-vehicle-bookings');

    $answer = (string) (new ReadArticle(new ToolContext(auth()->user(), $company->id, false)))
        ->handle(new Request(['id' => 'fleet-vehicle-bookings']));

    expect($answer)->toContain('Heading: Pick up the vehicle')
        ->toContain('Fleet → Fleet → Vehicle bookings')
        ->toContain('60 minutes before the booking starts');
});

it('finds the warehouse article when someone asks how to set up a new warehouse', function (): void {
    // H4 evaluation against a real provider, 2026-12-16: "How do I set up a
    // new warehouse?" was the one guide question answered without an article.
    $company = AssistantHelper::enable(AssistantHelper::company());
    AssistantHelper::user($company);

    expect(collect(SearchGuide::rank('How do I set up a new warehouse?'))->pluck('id')->take(3)->all())
        ->toContain('inventory-set-up-warehouse');

    $answer = (string) (new ReadArticle(new ToolContext(auth()->user(), $company->id, false)))
        ->handle(new Request(['id' => 'inventory-set-up-warehouse']));

    expect($answer)->toContain('Heading: Set up a new warehouse')
        ->toContain('Inventory → Configurations → Warehouse Management → Warehouses')
        ->toContain('Multi Steps Routes');
});

it('offers figures only after the company agreed, and only to someone who may see them', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    $withoutConsent = new DekaAgent(new ToolContext($clerk, $company->id, false));
    $withConsent = new DekaAgent(new ToolContext($clerk, $company->id, true));

    $dataTools = [OverdueInvoices::class, LateTransfers::class, PurchasesToReceive::class];

    expect(array_intersect(assistantToolNames($withoutConsent), $dataTools))->toBe([])
        // No invoice, transfer or purchase permission: no figures either.
        ->and(array_intersect(assistantToolNames($withConsent), $dataTools))->toBe([]);
});

it('offers the API reference only to an administrator', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    expect(assistantToolNames(new DekaAgent(new ToolContext($clerk, $company->id, false))))
        ->not->toContain(ApiReferenceTool::class);
});

it('escapes answers and drops every link the model wrote', function (): void {
    $html = (string) AnswerRenderer::toHtml("Steps:\n- Open **Sales**\n- Click [here](javascript:alert(1))\n\n<img src=x onerror=alert(1)> www.evil.example/x https://evil.example");

    expect($html)->toContain('<strong>Sales</strong>')
        ->toContain('<li>')
        ->toContain('here')
        ->not->toContain('javascript:')
        ->not->toContain('<img')
        ->not->toContain('evil.example')
        ->toContain('&lt;img');
});

it('keeps a figure card exactly as the tool counted it, and links it only to a list the person may open', function (): void {
    // Figure cards (2026-12-14, after OpenUI's closed component library): the
    // tool decides the card, never the model, and the link is checked like a
    // source. A clerk may not open the companies list, so that card has none.
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);
    $this->actingAs($clerk);

    $context = new ToolContext($clerk, $company->id, true);
    $context->addFigure('Overdue invoices', '3', CompanyResource::class);
    $context->addFigure('Still owed', 'GH₵ 120.00');

    expect($context->figures())->toBe([
        ['label' => 'Overdue invoices', 'value' => '3', 'url' => null],
        ['label' => 'Still owed', 'value' => 'GH₵ 120.00', 'url' => null],
    ]);
});

it('links a step only to a page of the person\'s own menu, never to an address the model wrote', function (): void {
    // AI blocks (user, 2026-12-14): the model writes the step text; the link
    // is looked up in the person's menu by our code (ShowSteps::pageIn()).
    $menu = [
        ['group' => 'Sales', 'label' => 'Invoices', 'url' => 'https://deka.test/admin/invoices'],
        ['group' => 'Sales', 'label' => 'Invoice templates', 'url' => 'https://deka.test/admin/templates'],
        ['group' => 'Purchase', 'label' => 'Purchase orders', 'url' => 'https://deka.test/admin/orders'],
    ];

    expect(ShowSteps::pageIn($menu, 'Invoices')['url'])->toBe('https://deka.test/admin/invoices')
        ->and(ShowSteps::pageIn($menu, 'purchase'))->not->toBeNull()
        // Two pages contain "invoice": too unsure, no link.
        ->and(ShowSteps::pageIn($menu, 'invoice'))->toBeNull()
        ->and(ShowSteps::pageIn($menu, 'https://evil.example/admin/invoices'))->toBeNull();

    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);
    $this->actingAs($clerk);

    $context = new ToolContext($clerk, $company->id, false);
    $answer = (string) (new ShowSteps($context))->handle(new Request(['steps' => [
        ['text' => "Open the list\n<script>alert(1)</script>", 'page' => 'https://evil.example'],
        ['text' => 'Press New', 'page' => 'A page nobody has'],
        ['text' => '   '],
    ]]));

    $steps = $context->blocks()[0];

    expect($answer)->toContain('2 steps, 0 with a link')
        ->and($steps['type'])->toBe('steps')
        ->and($steps['items'])->toHaveCount(2)
        ->and(collect($steps['items'])->pluck('url')->filter()->all())->toBe([])
        ->and($steps['items'][0]['text'])->toBe('Open the list <script>alert(1)</script>');

    $html = view('assistant::livewire.partials.answer-blocks', ['blocks' => $context->blocks()])->render();

    expect($html)->not->toContain('<script>')
        ->toContain('&lt;script&gt;')
        ->not->toContain('evil.example');
});

it('links a step to a page only when exactly one page of the menu fits its path', function (): void {
    // Production, 2026-12-15: with cluster pages in the menu several pages are
    // called "Invoices"; taking the first linked "Invoices → Customers →
    // Payments" to Accounting's invoices.
    $menu = [
        ['group' => 'Accounting › Customers', 'label' => 'Invoices', 'url' => 'https://deka.test/admin/accounting/invoices'],
        ['group' => 'Invoices › Customers', 'label' => 'Invoices', 'url' => 'https://deka.test/admin/invoices/invoices'],
        ['group' => 'Accounting › Customers', 'label' => 'Payments', 'url' => 'https://deka.test/admin/accounting/payments'],
        ['group' => 'Invoices › Customers', 'label' => 'Payments', 'url' => 'https://deka.test/admin/invoices/payments'],
        ['group' => 'Settings', 'label' => 'Deka AI', 'url' => 'https://deka.test/admin/settings/assistant'],
        ['group' => 'Settings › Settings', 'label' => 'Deka AI', 'url' => 'https://deka.test/admin/settings/assistant'],
    ];

    expect(ShowSteps::pageIn($menu, 'Invoices → Customers → Payments')['url'])->toBe('https://deka.test/admin/invoices/payments')
        ->and(ShowSteps::pageIn($menu, 'invoices > customers > invoices')['url'])->toBe('https://deka.test/admin/invoices/invoices')
        // Two different pages fit: no link rather than the wrong one.
        ->and(ShowSteps::pageIn($menu, 'Invoices'))->toBeNull()
        ->and(ShowSteps::pageIn($menu, 'Customers › Payments'))->toBeNull()
        // One page reached by two paths is still one page.
        ->and(ShowSteps::pageIn($menu, 'Deka AI')['url'])->toBe('https://deka.test/admin/settings/assistant');
});

it('keeps table rows for the person only, at most ten, and links the list only when the person may open it', function (): void {
    // Names to the person only (user, 2026-12-14): rows go into the block,
    // never into the text a tool returns to the model.
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);
    $this->actingAs($clerk);

    $context = new ToolContext($clerk, $company->id, true);
    $rows = array_map(fn (int $i): array => ['INV-26000'.$i, 'Customer '.$i], range(1, 12));
    $context->addTable('Oldest overdue invoices', ['Number', 'Customer'], $rows, 15, CompanyResource::class);

    $table = $context->blocks()[0];

    expect($table['rows'])->toHaveCount(ToolContext::MAX_TABLE_ROWS)
        ->and($table['more'])->toBe(5)
        ->and($table['url'])->toBeNull();

    $html = view('assistant::livewire.partials.answer-blocks', ['blocks' => [[...$table, 'url' => 'javascript:alert(1)']]])->render();

    expect($html)->toContain('Customer 10')
        ->not->toContain('Customer 11')
        ->not->toContain('javascript:');
});

it('charts only a measure the person may see, and refuses any other the model names', function (): void {
    // Free charts (user, 2026-12-14): the model picks from ChartMeasures,
    // built per person; every value is the module's own rule.
    $company = AssistantHelper::enable(AssistantHelper::company(), dataTools: true);
    $clerk = AssistantHelper::user($company);
    $this->actingAs($clerk);

    $context = new ToolContext($clerk, $company->id, true);

    expect(DrawChart::available())->toBeFalse()
        ->and(assistantToolNames(new DekaAgent($context)))->not->toContain(DrawChart::class);

    $answer = (string) (new DrawChart($context))->handle(new Request(['measure' => 'sales', 'periods' => 6]));

    expect($answer)->toStartWith('That figure cannot be charted for this person.')
        ->and($context->blocks())->toBe([])
        ->and($context->usedCompanyData())->toBeFalse();
});

it('draws a chart block from the values it is given, scaled to the largest', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company(), dataTools: true);
    $clerk = AssistantHelper::user($company);

    $context = new ToolContext($clerk, $company->id, true);
    $context->addChart('Sales', 'Total: GH₵ 300', ['Oct', 'Nov', 'Dec'], [100.0, 200.0, 0.0], ['100', '200', '0']);

    $html = view('assistant::livewire.partials.answer-blocks', ['blocks' => $context->blocks()])->render();

    expect($html)->toContain('role="img"')
        ->toContain('Sales: Oct 100, Nov 200, Dec 0')
        ->toContain('calc(1 * (100% - .875rem))')
        ->toContain('calc(0.5 * (100% - .875rem))');
});

it('stops adding blocks once an answer has enough', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);
    $context = new ToolContext($clerk, $company->id, false);

    foreach (range(1, ToolContext::MAX_BLOCKS) as $i) {
        expect($context->addChart('C'.$i, '', ['a', 'b'], [1.0, 2.0], ['1', '2']))->toBeTrue();
    }

    expect($context->addChart('One too many', '', ['a', 'b'], [1.0, 2.0], ['1', '2']))->toBeFalse()
        ->and($context->blocks())->toHaveCount(ToolContext::MAX_BLOCKS);
});

it('keeps the steps, without their links, in an answer learned for later', function (): void {
    // The steps are drawn outside the text; a learned answer is read by
    // other companies, so it gets the step text and no menu link.
    $answer = new Message([
        'role'    => Message::ROLE_ASSISTANT,
        'content' => 'Here is how.',
        'blocks'  => [['type' => 'steps', 'items' => [
            ['text' => 'Open Invoices', 'url' => 'https://deka.test/admin/invoices', 'page' => 'Sales › Invoices'],
            ['text' => 'Press New', 'url' => null, 'page' => null],
        ]]],
    ]);

    expect(AnswerLearning::answerText($answer))->toBe("Here is how.\n\n1. Open Invoices\n2. Press New")
        ->not->toContain('deka.test');
});

it('ranks only what the person may see, and refuses any other ranking the model names', function (): void {
    // Top 10 answers (owner, 2026-12-14): the model picks from Rankings,
    // built per person from the dashboards they may open.
    $company = AssistantHelper::enable(AssistantHelper::company(), dataTools: true);
    $clerk = AssistantHelper::user($company);
    $this->actingAs($clerk);

    $context = new ToolContext($clerk, $company->id, true);

    expect(TopTen::available())->toBeFalse()
        ->and(assistantToolNames(new DekaAgent($context)))->not->toContain(TopTen::class);

    $answer = (string) (new TopTen($context))->handle(new Request(['of' => 'customers', 'period' => 'this_year']));

    expect($answer)->toStartWith('That cannot be ranked for this person.')
        ->and($context->blocks())->toBe([])
        ->and($context->usedCompanyData())->toBeFalse();
});

it('shows the top customers to the person and sends the model only ranks and amounts, never a name', function (): void {
    // Names to the person only (owner, 2026-12-14): the table carries them,
    // the text returned to the model does not.
    TestBootstrapHelper::ensurePluginInstalled('sales');
    PluginAccess::flush();
    Carbon::setTestNow('2026-03-31 12:00:00');

    $company = AssistantHelper::enable(AssistantHelper::company(), dataTools: true);
    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());

    DashboardFixtureHelper::sales($company, $other);

    $widget = array_key_first(FilamentShield::getWidgets()[TopCustomersTable::class]['permissions'] ?? []);

    expect($widget)->not->toBeNull();

    $clerk = AssistantHelper::user($company, ['page_assistant_ask_deka', 'page_sale_sales_dashboard', $widget]);
    $clerk->forceFill(['resource_permission' => 'global'])->saveQuietly();

    $context = new ToolContext($clerk, $company->id, true);

    expect(assistantToolNames(new DekaAgent($context)))->toContain(TopTen::class);

    $answer = (string) (new TopTen($context))->handle(new Request(['of' => 'customers', 'period' => 'this_month']));
    $table = $context->blocks()[0];

    expect(array_column($table['rows'], 1))->toBe(['Customer X', 'Customer Y'])
        ->and($answer)->toContain('#1:')
        ->toContain('#2:')
        ->not->toContain('Customer X')
        ->not->toContain('Customer Y')
        ->not->toContain('Other client customer')
        ->and($context->usedCompanyData())->toBeTrue();

    // The products table needs its own widget permission.
    expect((string) (new TopTen($context))->handle(new Request(['of' => 'products'])))->toStartWith('That cannot be ranked for this person.');
});
