<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Support\ProcedureAnswers;

/**
 * Finds this company's published procedures for a question (D-SOP-12).
 *
 * What the model gets depends on the company's own agreement to send
 * procedure text (AssistantAccess::procedureTextAllowed()). With it: ids,
 * titles and summaries, to read with read_procedure. Without it: only how
 * many were found; the titles and links go to the person's panel through
 * ToolContext, so the question is still answered and no text leaves DEKA.
 */
class SearchProcedures implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public static function available(ToolContext $context): bool
    {
        return ProcedureAnswers::mayRead($context->user, $context->companyId);
    }

    public function description(): Stringable|string
    {
        return $this->context->procedureText
            ? 'Search this company\'s own procedures (how it does its work: devices, installations, internal rules). Returns ids, titles and summaries. Use a few keywords in the language of the question.'
            : 'Search this company\'s own procedures (how it does its work: devices, installations, internal rules). Matching procedures are shown to the person as links; you are told only how many there are. Use a few keywords in the language of the question.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('A few keywords, for example "APN Teltonika"')->required(),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        if (! static::available($this->context)) {
            return 'This person may not read procedures.';
        }

        $this->context->markCompanyData();

        $found = ProcedureAnswers::find($this->context->user, $this->context->companyId, (string) $request->string('query'));

        if ($found === []) {
            return 'No published procedure matches these words.';
        }

        if (! $this->context->procedureText) {
            foreach (ProcedureAnswers::sources($found) as $source) {
                $this->context->addSource($source['kind'], $source['title'], $source['url']);
            }

            return 'Procedures found: '.count($found).'. Their links are shown to the person below your answer. You cannot read them: say that these procedures match, and do not guess what they contain.';
        }

        return collect($found)
            ->map(fn (array $procedure): string => sprintf('id: %d | %s: %s', $procedure['id'], $procedure['title'], $procedure['summary']))
            ->implode("\n");
    }
}
