<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Support\ProcedureAnswers;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Support\ProcedureDocument;

/**
 * One published procedure of this company as plain text (D-SOP-12). Offered
 * only when the company agreed to send procedure text and the person may
 * read procedures; both are asked again here, and the id from the model is
 * looked up in this company's published procedures only.
 *
 * Left out on purpose: photos and their paths, field notes, the owner and
 * other people's names, files, and anything in the draft.
 */
class ReadProcedure implements Tool
{
    protected const MAX_CHARACTERS = 8000;

    public const NOT_FOUND = 'There is no published procedure with this id that this person may read.';

    public function __construct(protected ToolContext $context) {}

    public static function available(ToolContext $context): bool
    {
        return $context->procedureText && ProcedureAnswers::mayRead($context->user, $context->companyId);
    }

    public function description(): Stringable|string
    {
        return 'Read one of this company\'s own procedures in full, by the id search_procedures returned.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The procedure id from search_procedures')->required(),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        if (! static::available($this->context)) {
            return 'This person may not read procedures here.';
        }

        $id = $request->integer('id');
        $procedure = $id > 0 ? ProcedureAnswers::published($id, $this->context->companyId) : null;
        $version = $procedure?->currentVersion();

        if (! $version instanceof Version) {
            return self::NOT_FOUND;
        }

        $this->context->markCompanyData();

        $document = ProcedureDocument::fromVersion($version, $procedure);

        if ($url = ProcedureAnswers::url($id)) {
            $this->context->addSource(ProcedureAnswers::SOURCE_KIND, $document['title'], $url);
        }

        $text = static::plainText($document);

        // Said, not silent: steps missing from the end of an installation
        // must not be passed on as the whole procedure.
        return mb_strlen($text) > self::MAX_CHARACTERS
            ? mb_substr($text, 0, self::MAX_CHARACTERS)."\n\n(The procedure continues. Tell the person to open it for the remaining steps.)"
            : $text;
    }

    /**
     * @param  array<string, mixed>  $document  ProcedureDocument::fromVersion()
     */
    protected static function plainText(array $document): string
    {
        $lines = ['Title: '.$document['title']];

        foreach (['Summary' => 'summary', 'Minutes' => 'minutes', 'Tools needed' => 'tools', 'Safety' => 'safety_note'] as $label => $key) {
            if (filled($document[$key])) {
                $lines[] = $label.': '.$document[$key];
            }
        }

        if ($document['tags'] !== []) {
            $lines[] = 'Tags: '.implode(', ', $document['tags']);
        }

        foreach ($document['steps'] as $step) {
            $lines[] = '';
            $lines[] = 'Step '.$step['number'].': '.$step['title'];

            foreach ($step['lines'] as $line) {
                $lines[] = '- '.$line;
            }

            if ($step['command'] !== null) {
                $lines[] = 'Command to copy exactly: '.$step['command'];
            }
        }

        return implode("\n", $lines);
    }
}
