<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Support\Services\ApiReference;

/**
 * The company's API reference, for administrators only.
 *
 * Offered at all only when ApiReference::allows() (DekaAgent::tools()), and
 * every read goes back through ApiReference, which repeats the administrator
 * check and lists only modules the company has (protected decision "Help ›
 * Developers tab").
 */
class ApiReferenceTool implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public function description(): Stringable|string
    {
        return 'Look up the DEKA REST API for this company. Without a module, lists the modules. With a module key, lists its endpoints (method, path, title).';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'module' => $schema->string()->description('Optional module key from the list, for example "sales"'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $reference = app(ApiReference::class);
        $key = trim((string) $request->string('module'));

        if ($key === '') {
            $modules = $reference->availableModules();

            return $modules === []
                ? 'No API modules are available to this person in this company.'
                : collect($modules)->map(fn (array $module): string => $module['key'].' ('.$module['count'].' endpoints)')->implode("\n");
        }

        $module = $reference->module($key);

        if ($module === null) {
            return 'That module is not available to this person in this company.';
        }

        $lines = [];

        foreach ($module['resources'] as $resource) {
            foreach ($resource['endpoints'] ?? [] as $endpoint) {
                $lines[] = $endpoint['method'].' '.$endpoint['path'].' - '.$endpoint['title'];
            }
        }

        return mb_substr(implode("\n", $lines), 0, 8000);
    }
}
