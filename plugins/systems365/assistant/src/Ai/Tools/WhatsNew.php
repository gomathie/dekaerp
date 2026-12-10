<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Support\Filament\Pages\WhatsNew as WhatsNewPage;

/**
 * Recent released changes, through the What's New page's own reader, which
 * never returns the "Unreleased" block (D-WN-1).
 */
class WhatsNew implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public function description(): Stringable|string
    {
        return 'List what changed in DEKA in the most recent releases.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request): Stringable|string
    {
        $releases = array_slice(WhatsNewPage::loadReleases(), 0, 3);

        if ($releases === []) {
            return 'No release notes are available.';
        }

        $this->context->addSource('page', __('assistant::assistant.sources.whats-new'), WhatsNewPage::getUrl());

        $lines = [];

        foreach ($releases as $release) {
            $lines[] = trim(($release['version'] ?? '').' '.($release['date'] ?? ''));

            foreach (($release['sections'] ?? []) as $section) {
                $lines[] = '  '.($section['label'] ?? '');

                foreach (($section['items'] ?? []) as $item) {
                    $lines[] = '  - '.trim(html_entity_decode(strip_tags((string) ($item['html'] ?? '')), ENT_QUOTES | ENT_HTML5));
                }
            }
        }

        return mb_substr(implode("\n", $lines), 0, 8000);
    }
}
