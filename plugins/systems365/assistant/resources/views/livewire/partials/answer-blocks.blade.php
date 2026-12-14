{{--
    Steps, tables and charts under an answer (ToolContext::blocks()). Every
    value was built by our own tools; the model never writes a block. All text
    is printed escaped, and a link is drawn only when it points into this
    application (blocks hold only addresses our code built; this is the
    backstop if a stored row were ever changed).
--}}
@php
    $ours = fn (?string $url): bool => filled($url) && (str_starts_with($url, url('/').'/') || $url === url('/'));
    $line = 'color-mix(in srgb, currentColor 15%, transparent)';
@endphp

@foreach ($blocks as $block)
    @switch($block['type'] ?? null)
        @case('steps')
            <ol style="margin: .5rem 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: .375rem;">
                @foreach ((array) ($block['items'] ?? []) as $step)
                    <li style="display: flex; gap: .5rem; align-items: flex-start;">
                        <span aria-hidden="true" style="flex: none; width: 1.375rem; height: 1.375rem; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 600; background: rgb(var(--primary-50)); color: rgb(var(--primary-700));">{{ $loop->iteration }}</span>
                        <span style="min-width: 0;">
                            {{ $step['text'] ?? '' }}
                            @if ($ours($step['url'] ?? null))
                                <x-filament::link :href="$step['url']" size="xs" icon="heroicon-m-arrow-top-right-on-square">{{ $step['page'] ?? __('assistant::assistant.blocks.open') }}</x-filament::link>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ol>
            @break

        @case('table')
            <div style="margin: .5rem 0;">
                <div style="font-size: .75rem; font-weight: 600; margin-bottom: .25rem;">{{ $block['title'] ?? '' }}</div>
                <div style="overflow-x: auto; border: 1px solid {{ $line }}; border-radius: .5rem;">
                    <table style="width: 100%; border-collapse: collapse; font-size: .75rem; font-variant-numeric: tabular-nums;">
                        <thead>
                            <tr>
                                @foreach ((array) ($block['columns'] ?? []) as $column)
                                    <th scope="col" style="text-align: start; padding: .375rem .5rem; font-weight: 600; color: rgb(var(--gray-500)); border-bottom: 1px solid {{ $line }}; white-space: nowrap;">{{ $column }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ((array) ($block['rows'] ?? []) as $row)
                                <tr>
                                    @foreach ((array) $row as $cell)
                                        <td style="padding: .375rem .5rem; border-top: 1px solid {{ $line }}; white-space: nowrap;">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (($block['more'] ?? 0) > 0 || $ours($block['url'] ?? null))
                    <div style="margin-top: .25rem; display: flex; gap: .5rem; align-items: center; font-size: .75rem; color: rgb(var(--gray-500));">
                        @if (($block['more'] ?? 0) > 0)
                            <span>{{ trans_choice('assistant::assistant.blocks.more', (int) $block['more'], ['count' => number_format((int) $block['more'])]) }}</span>
                        @endif
                        @if ($ours($block['url'] ?? null))
                            <x-filament::link :href="$block['url']" size="xs">{{ __('assistant::assistant.blocks.open-list') }}</x-filament::link>
                        @endif
                    </div>
                @endif
            </div>
            @break

        @case('chart')
            @php
                $values = array_map('floatval', (array) ($block['values'] ?? []));
                $peak = max(array_map('abs', $values ?: [0])) ?: 1;
            @endphp
            <figure style="margin: .5rem 0; border: 1px solid {{ $line }}; border-radius: .5rem; padding: .5rem .625rem;">
                <figcaption style="display: flex; justify-content: space-between; gap: .5rem; flex-wrap: wrap; font-size: .75rem;">
                    <span style="font-weight: 600;">{{ $block['title'] ?? '' }}</span>
                    <span style="color: rgb(var(--gray-500));">{{ $block['summary'] ?? '' }}</span>
                </figcaption>
                <div role="img" aria-label="{{ ($block['title'] ?? '').': '.collect($block['labels'] ?? [])->zip($block['display'] ?? [])->map(fn ($pair) => $pair[0].' '.$pair[1])->implode(', ') }}" style="display: flex; align-items: flex-end; gap: .25rem; height: 7rem; margin-top: .5rem;">
                    @foreach ($values as $index => $value)
                        <div title="{{ ($block['labels'][$index] ?? '').': '.($block['display'][$index] ?? '') }}" style="flex: 1 1 0; min-width: 0; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: .125rem;">
                            <span aria-hidden="true" style="font-size: .625rem; color: rgb(var(--gray-500)); white-space: nowrap; overflow: hidden; text-overflow: clip; max-width: 100%;">{{ $block['display'][$index] ?? '' }}</span>
                            <span aria-hidden="true" style="width: 100%; max-width: 2rem; border-radius: .25rem .25rem 0 0; height: calc({{ max(0.02, round(abs($value) / $peak, 3)) }} * (100% - .875rem)); background: rgb(var({{ $value < 0 ? '--danger-500' : '--primary-500' }}));"></span>
                        </div>
                    @endforeach
                </div>
                <div aria-hidden="true" style="display: flex; gap: .25rem; margin-top: .25rem; border-top: 1px solid {{ $line }}; padding-top: .25rem;">
                    @foreach ((array) ($block['labels'] ?? []) as $label)
                        <span style="flex: 1 1 0; min-width: 0; text-align: center; font-size: .625rem; color: rgb(var(--gray-500)); white-space: nowrap; overflow: hidden;">{{ $label }}</span>
                    @endforeach
                </div>
            </figure>
            @break
    @endswitch
@endforeach
