@php
    $total = count($document['steps']);
    $current = max(1, min((int) ($this->step ?? 1), $total));
    $step = $document['steps'][$current - 1];
@endphp

<div class="sop-sbs" wire:key="sop-sbs-{{ $current }}">
    <div class="sop-sbs__top sop-no-print">
        <button type="button" class="sop-btn" wire:click="showAllSteps" aria-label="{{ __('procedures::procedures.read.all-steps') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
        <div class="sop-sbs__context">
            <b>{{ $document['title'] }}</b><br>
            {{ __('procedures::procedures.read.step-of', ['step' => $current, 'total' => $total]) }}
        </div>
    </div>

    <div class="sop-dots" aria-hidden="true">
        @for ($dot = 1; $dot <= $total; $dot++)
            <span data-done="{{ $dot <= $current ? 'true' : 'false' }}"></span>
        @endfor
    </div>

    <div class="sop-sbs__head">
        <span class="sop-step__num">{{ $current }}</span>
        <h2 class="sop-sbs__title" data-step-title>{{ $step['title'] }}</h2>
    </div>

    @include('procedures::filament.pages.partials.step', ['step' => $step])

    <div class="sop-no-print" data-add-note>{{ ($this->addNoteAction)(['step' => $current]) }}</div>

    @if ($current === $total && filled($document['safety_note']))
        <div class="sop-banner sop-banner--safety" role="note">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
            <span class="sop-banner__text">{{ $document['safety_note'] }}</span>
        </div>
    @endif

    @if ($current === $total && $this->trainingState() === 'confirm')
        <div class="sop-no-print" data-training-read>{{ $this->confirmReadAction }}</div>
    @endif

    <div class="sop-sbs__nav">
        <button type="button" class="sop-btn" wire:click="previousStep" @disabled($current <= 1)>
            {{ __('procedures::procedures.read.back') }}
        </button>
        @if ($current < $total)
            <button type="button" class="sop-btn sop-btn--primary" wire:click="nextStep">
                {{ __('procedures::procedures.read.next', ['step' => $current + 1]) }}
            </button>
        @else
            <button type="button" class="sop-btn sop-btn--primary" wire:click="showAllSteps">
                {{ __('procedures::procedures.read.done') }}
            </button>
        @endif
    </div>
</div>
