<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Support\ChartMeasures;

/**
 * Draws a chart of one of this company's figures over recent months or weeks
 * (AI blocks, user 2026-12-14: "free charts from any question").
 *
 * The model picks the measure from ChartMeasures::available() (only those
 * this person may see; the list in the schema is built per person), the
 * number of periods and months or weeks. Every value is computed by the
 * module's own rule; the model cannot pass a query, a column or a label.
 * Offered only when the company agreed to send its figures (AQ4), like the
 * other figure tools.
 */
class DrawChart implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public static function available(): bool
    {
        return ChartMeasures::available() !== [];
    }

    public function description(): Stringable|string
    {
        return 'Draw a bar chart of one of this company\'s figures over the last months or weeks, for questions like "how did sales go this year" or "show money in by week". The chart is shown to the person; you get the values to describe it briefly. Use it once per measure, only for a trend over time.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'measure' => $schema->string()->enum(array_keys(ChartMeasures::available()))->description('What to chart')->required(),
            'by'      => $schema->string()->enum(['month', 'week'])->description('Months or weeks; months unless the person asked for weeks'),
            'periods' => $schema->integer()->min(2)->max(ChartMeasures::MAX_MONTHS)->description('How many months or weeks, ending now; 6 months unless asked'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $measures = ChartMeasures::available();
        $key = (string) ($request['measure'] ?? '');

        // Re-checked here: the schema's list was built when the question
        // started, and a model can send any string.
        if (! isset($measures[$key])) {
            return 'That figure cannot be charted for this person. Available: '.implode(', ', array_keys($measures)).'.';
        }

        $this->context->markCompanyData();

        $measure = $measures[$key];
        $by = ($request['by'] ?? 'month') === 'week' ? 'week' : 'month';
        $periods = ChartMeasures::periods($by, (int) ($request['periods'] ?? 6));

        $labels = [];
        $values = [];
        $display = [];

        foreach ($periods as [$start, $end, $label]) {
            $value = round((float) ($measure['value'])($start, $end), 2);
            $labels[] = $label;
            $values[] = $value;
            $display[] = ChartMeasures::display($value, $measure['money']);
        }

        $total = array_sum($values);
        $summary = __('assistant::assistant.charts.total', [
            'amount' => $measure['money'] ? compact_money($total, current_company()?->currency?->name) : number_format($total),
        ]);

        if (! $this->context->addChart($measure['label'], $summary, $labels, $values, $display)) {
            return 'This answer already shows enough; describe the figures in text.';
        }

        $lines = ['Chart shown to the person: '.$key.', by '.$by.($measure['money'] ? ', in the company currency' : '')];

        foreach ($labels as $index => $label) {
            $lines[] = $label.': '.$display[$index];
        }

        $lines[] = 'Total: '.($measure['money'] ? compact_money($total, current_company()?->currency?->name) : number_format($total));
        $lines[] = 'As of: '.now()->toDateString();

        return implode("\n", $lines);
    }
}
