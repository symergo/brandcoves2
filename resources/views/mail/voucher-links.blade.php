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

@if ($claimUrl)
{{ __('site.vouchers.mail.claim_line') }}

<x-mail::button :url="$claimUrl" color="success">
{{ __('site.vouchers.mail.claim_button') }}
</x-mail::button>

@endif
@if ($stopUrl)
<small>{{ __('site.vouchers.activity.why') }} [{{ __('site.vouchers.activity.stop') }}]({{ $stopUrl }})</small>
@else
<small>{{ __('site.vouchers.mail.not_you') }}</small>
@endif
</x-mail::message>
