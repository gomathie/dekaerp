{{-- No indentation: Markdown renders a line indented four spaces as a code block. --}}
{{-- Escaped output only: company and inviter names are typed by users. --}}
<x-mail::message>
@if ($inviterName)
{{ __('security::views/emails/user-invitation.body-with-inviter', ['inviter' => $inviterName, 'company' => $companyName]) }}
@else
{{ __('security::views/emails/user-invitation.body', ['company' => $companyName]) }}
@endif

{{ __('security::views/emails/user-invitation.instructions') }}

<x-mail::button :url="$acceptUrl">
{{ __('security::views/emails/user-invitation.create-account') }}
</x-mail::button>

{{ __('security::views/emails/user-invitation.expires', ['date' => $expiresOn]) }}

<x-slot:subcopy>
{{-- A short link text, not the signed address itself (U146): the address ran over five lines on a phone. --}}
{{ __('security::views/emails/user-invitation.link-fallback') }} [{{ __('security::views/emails/user-invitation.link-label') }}]({{ $acceptUrl }})

{{ __('security::views/emails/user-invitation.discard-email') }}
</x-slot:subcopy>
</x-mail::message>
