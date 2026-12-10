<x-filament-panels::page>
    @foreach ($this->summaryLines() as $line)
        <p style="font-size: .875rem; line-height: 1.5rem;">{{ $line }}</p>
    @endforeach

    {{ $this->table }}
</x-filament-panels::page>
