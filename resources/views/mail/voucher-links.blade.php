@php
    app()->setLocale($language);
@endphp

<x-mail::message>
# {{ __('site.vouchers.mail.heading', ['name' => $toName]) }}

{{ __('site.vouchers.mail.giver_line') }}

<x-mail::button :url="$giverUrl">
{{ __('site.vouchers.mail.giver_button') }}
</x-mail::button>

{{ __('site.vouchers.mail.receiver_line', ['name' => $toName]) }}

{{ $receiverUrl }}

<small>{{ __('site.vouchers.mail.not_you') }}</small>
</x-mail::message>
