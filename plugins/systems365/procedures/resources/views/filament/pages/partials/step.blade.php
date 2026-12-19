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

@if ($step['lines'] !== [])
    <ul class="sop-lines">
        @foreach ($step['lines'] as $line)
            <li>{{ $line }}</li>
        @endforeach
    </ul>
@endif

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
