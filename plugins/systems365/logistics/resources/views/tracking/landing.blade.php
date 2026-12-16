@extends('logistics::stop-link.layout', ['title' => __('logistics::tracking.title')])

@section('body')
    {{--
        WP-16: the token is in the address's fragment, which the browser never
        sends to a server, so it cannot reach an access log (WP-5b, section 0b).
        The page posts it in the request body and shows the answer. It stays in
        the address bar so the customer can refresh or keep the link.
    --}}
    <style>
        .state { display: inline-block; margin: 8px 0 4px; padding: 4px 12px; border-radius: 999px; background: #eef2f6; font-weight: 600; }
        .state-delivered { background: #ecfdf3; color: var(--ok); }
        .state-failed_delivery, .state-returned { background: #fef3f2; color: var(--danger); }
        .state-out_for_delivery { background: #fffaeb; color: #93370d; }
        .milestones { margin: 0; padding: 0; list-style: none; }
        .milestones li { padding: 10px 0; border-bottom: 1px solid var(--line); }
        .milestones li:last-child { border-bottom: 0; }
        .card h2 { margin: 4px 0; font-size: 20px; }
        .card h3 { margin: 0 0 8px; font-size: 16px; }
    </style>

    <header>
        <h1>{{ __('logistics::tracking.title') }}</h1>
    </header>

    <main id="tracking" aria-live="polite">
        <div class="card centred">
            <p class="note">{{ __('logistics::tracking.loading') }}</p>
        </div>
    </main>

    <template id="tracking-unavailable">
        <div class="card centred">
            <h2>{{ __('logistics::tracking.unavailable.title') }}</h2>
            <p class="note">{{ __('logistics::tracking.unavailable.message') }}</p>
        </div>
    </template>

    <script>
        (function () {
            var main = document.getElementById('tracking');
            var unavailable = document.getElementById('tracking-unavailable').innerHTML;
            var token = (window.location.hash || '').slice(1);

            if (! /^[A-Za-z0-9]{64}$/.test(token)) {
                main.innerHTML = unavailable;

                return;
            }

            var body = new URLSearchParams();
            body.append('token', token);

            fetch({{ \Illuminate\Support\Js::from(route('logistics.tracking.status', [], false)) }}, {
                method: 'POST',
                body: body,
                credentials: 'omit',
                referrerPolicy: 'no-referrer',
                headers: { 'Accept': 'text/html' }
            })
                .then(function (response) {
                    if (! response.ok) {
                        throw new Error('unavailable');
                    }

                    return response.text();
                })
                .then(function (html) {
                    main.innerHTML = html;
                })
                .catch(function () {
                    main.innerHTML = unavailable;
                });
        })();
    </script>
@endsection
