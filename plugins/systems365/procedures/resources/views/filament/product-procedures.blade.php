{{-- "How to set this up" on a product (plan 14 Task 10). Titles are typed by
     people and printed escaped; the links are our own. Inline styles: no new
     utility classes, so no CSS build. --}}
<ul data-product-procedures style="margin: 0; padding: 0; list-style: none; display: grid; gap: 0.5rem;">
    @foreach (\Systems365\Procedure\Filament\ProductContributions::proceduresFor($getRecord(), auth()->user()) as $procedure)
        <li>
            <x-filament::link :href="$procedure['url']" icon="heroicon-m-arrow-right" icon-position="after">
                {{ $procedure['title'] }}
            </x-filament::link>
        </li>
    @endforeach
</ul>
