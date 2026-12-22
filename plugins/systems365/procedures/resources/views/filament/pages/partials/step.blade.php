{{--
    One step of a procedure. Every value is printed escaped: the text was
    typed by a company user. The command is shown exactly as typed inside
    <code>, never run or interpreted, with a Copy button.
--}}
@if ($step['photos'] !== [])
    <div class="sop-photos">
        @foreach ($step['photos'] as $photo)
            @php($photoUrl = $this->photoUrl($photo['path']))
            @if ($photoUrl)
                <figure class="sop-photo">
                    <a href="{{ $photoUrl }}" target="_blank" rel="noopener noreferrer">
                        <img src="{{ $photoUrl }}" alt="{{ $photo['caption'] ?: $step['title'] }}" loading="lazy">
                    </a>
                    @if (filled($photo['caption']))
                        <figcaption>{{ $photo['caption'] }}</figcaption>
                    @endif
                </figure>
            @endif
        @endforeach
    </div>
@endif

@foreach (\Systems365\Procedure\Support\ProcedureDocument::blocks($step['lines']) as $block)
    @if ($block['type'] === 'table')
        <div class="sop-table-wrap">
            <table class="sop-table">
                <thead>
                    <tr>
                        @foreach ($block['rows'][0] as $cell)
                            <th scope="col">{{ $cell }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (array_slice($block['rows'], 1) as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <ul class="sop-lines">
            @foreach ($block['lines'] as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
    @endif
@endforeach

@if (filled($step['command']))
    <div
        class="sop-command"
        x-data="{
            copied: false,
            copy() {
                const text = this.$refs.command.textContent;
                const done = () => { this.copied = true; setTimeout(() => this.copied = false, 2000); };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(done);
                    return;
                }
                const range = document.createRange();
                range.selectNodeContents(this.$refs.command);
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
                document.execCommand('copy');
                selection.removeAllRanges();
                done();
            },
        }"
    >
        <code x-ref="command">{{ $step['command'] }}</code>
        <button type="button" x-on:click="copy()" data-copy-command>
            <span x-show="! copied">{{ __('procedures::procedures.read.copy') }}</span>
            <span x-show="copied" x-cloak>{{ __('procedures::procedures.read.copied') }}</span>
        </button>
    </div>
@endif
