@php
    app()->setLocale($language);
@endphp

<x-mail::message>
# {{ $heading }}

@if ($event === 'following')
{{ __('site.vouchers.activity.following_line', $params) }}
@endif

<x-mail::button :url="$pageUrl">
{{ __('site.vouchers.activity.button') }}
</x-mail::button>

@if ($claimUrl)
{{ __($claimReceiver ? 'site.vouchers.mail.claim_line_receiver' : 'site.vouchers.mail.claim_line') }}

<x-mail::button :url="$claimUrl" color="success">
{{ __($claimReceiver ? 'site.vouchers.mail.claim_button_receiver' : 'site.vouchers.mail.claim_button') }}
</x-mail::button>

@endif
<small>{{ __('site.vouchers.activity.why') }} [{{ __('site.vouchers.activity.stop') }}]({{ $stopUrl }})</small>
</x-mail::message>
