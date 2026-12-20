{{-- Team progress on a track (plan 12 Task 8). Rows come from
     Training::teamProgress(), which re-checks manage_procedure_track in the
     track's company. Names are printed escaped. Inline styles: no new
     utility classes, so no CSS build. --}}
<x-filament::section :heading="__('procedures::training.team.title')">
    <div data-team-progress>
        @if ($rows === [])
            <p style="margin: 0; font-size: 0.875rem; opacity: 0.7;">{{ __('procedures::training.team.nobody') }}</p>
        @else
            <ul style="margin: 0; padding: 0; list-style: none;">
                @foreach ($rows as $row)
                    <li style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem; padding: 0.5rem 0; font-size: 0.875rem; border-bottom: 1px solid rgba(127, 127, 127, 0.15);">
                        <span style="font-weight: 500;">{{ $row['user']->name }}</span>
                        <span style="opacity: 0.7;">
                            {{ __('procedures::training.team.progress', ['done' => $row['done'], 'total' => $row['total']]) }}
                            ·
                            {{ ! $row['can_read'] ? __('procedures::training.team.no-access') : ($row['started_at'] ? __('procedures::training.team.started', ['date' => $row['started_at']->translatedFormat('j M Y')]) : __('procedures::training.team.not-started')) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament::section>
