{{-- Status chips under a company's name on the staff company page. --}}
<span class="flex flex-wrap gap-2">
    @foreach ($chips as [$label, $color])
        <x-filament::badge :color="$color">{{ $label }}</x-filament::badge>
    @endforeach
</span>
