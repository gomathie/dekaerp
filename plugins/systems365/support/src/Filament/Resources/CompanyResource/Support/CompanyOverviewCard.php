<?php

namespace Systems365\Support\Filament\Resources\CompanyResource\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

/**
 * One card on the company page's Overview tab (user-approved design,
 * 2026-12-10): a heading, a one-line state, a short explanation and a link
 * to the tab or page where it is changed. Each plugin contributes its own
 * card through CompanySchemaRegistry's `page.overview` slot, so the cards
 * look alike without support knowing what they say.
 */
class CompanyOverviewCard
{
    /**
     * @param  Closure(): string|string  $title
     * @param  Closure(): ?string|string|null  $body
     * @param  Closure(): ?string|string|null  $url
     */
    public static function make(string $key, string $heading, Closure|string $title, Closure|string|null $body, string $cta, Closure|string|null $url): Section
    {
        return Section::make($heading)
            ->key('company-card-'.$key, isInheritable: false)
            ->compact()
            ->schema([
                Text::make($title)->weight(FontWeight::SemiBold)->size(TextSize::Large),
                Text::make($body)->color('gray'),
                Actions::make([
                    Action::make('open_'.$key)
                        ->label($cta)
                        ->link()
                        ->url($url)
                        ->visible(fn (Action $action): bool => filled($action->getUrl())),
                ]),
            ]);
    }
}
