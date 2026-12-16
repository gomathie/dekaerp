<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Support\Rankings;

/**
 * Top 10 customers, products or suppliers of the current company over a
 * period (owner, 2026-12-14: "top customers this year").
 *
 * The model picks a ranking from Rankings::available() (built per person)
 * and a period from Rankings::PERIODS; every row comes from the dashboard
 * table's own query. Names go to the person only, in the table block
 * (ToolContext::addTable()); the model gets the ranks and amounts without
 * names, so it can describe the spread but never repeat or send a name.
 * Offered only when the company agreed to send its figures (AQ4).
 */
class TopTen implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public static function available(): bool
    {
        return Rankings::available() !== [];
    }

    public function description(): Stringable|string
    {
        return 'Show this company\'s top 10 customers, products or suppliers over a period, for questions like "who are my top customers this year" or "best selling products last month". The table with the names is shown to the person; you get only the ranks and amounts, without names, to describe it briefly. Never guess or invent a name.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'of'     => $schema->string()->enum(array_keys(Rankings::available()))->description('What to rank')->required(),
            'period' => $schema->string()->enum(Rankings::PERIODS)->description('The period; this_year unless the person asked for another'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $rankings = Rankings::available();
        $key = (string) ($request['of'] ?? '');

        // Re-checked here: the schema's list was built when the question
        // started, and a model can send any string.
        if (! isset($rankings[$key])) {
            return 'That cannot be ranked for this person. Available: '.implode(', ', array_keys($rankings)).'.';
        }

        $period = in_array($request['period'] ?? null, Rankings::PERIODS, true) ? (string) $request['period'] : 'this_year';
        [$start, $end] = Rankings::period($period);

        $this->context->markCompanyData();

        $ranking = $rankings[$key];
        $rows = ($ranking['rows'])($start, $end);
        $currency = current_company()?->currency?->name;

        $range = $start->translatedFormat('j M Y').' – '.$end->translatedFormat('j M Y');

        if ($rows === []) {
            return 'Nothing to rank: no '.$key.' with an amount between '.$start->toDateString().' and '.$end->toDateString().'.';
        }

        $shown = $this->context->addTable(
            $ranking['title'].' · '.$range,
            ['#', $ranking['name'], $ranking['count'], $ranking['amount']],
            array_map(fn (array $row, int $index): array => [
                (string) ($index + 1),
                (string) ($row['name'] ?? __('assistant::assistant.rankings.no-name')),
                number_format($row['count'], fmod($row['count'], 1.0) === 0.0 ? 0 : 2),
                money($row['amount'], $currency),
            ], $rows, array_keys($rows)),
            count($rows),
            $ranking['resource'],
        );

        if (! $shown) {
            return 'This answer already shows enough; say the ranking can be asked for again.';
        }

        // No name, no id: only the ranks and amounts leave DEKA.
        $lines = [
            'Table shown to the person: top '.count($rows).' '.$key.' by '.$ranking['meaning'].', from '.$start->toDateString().' to '.$end->toDateString().', in the company currency. The names are shown to the person only; you do not have them.',
        ];

        foreach ($rows as $index => $row) {
            $lines[] = '#'.($index + 1).': '.money($row['amount'], $currency);
        }

        $lines[] = 'Together: '.money(array_sum(array_column($rows, 'amount')), $currency);
        $lines[] = 'As of: '.now()->toDateString();

        return implode("\n", $lines);
    }
}
