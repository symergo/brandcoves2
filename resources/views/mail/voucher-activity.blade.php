@php
    app()->setLocale($language);
    // The receiver's "use this voucher" is the one to press, so it is the red
    // one and comes first; then the plain link to the page is the second choice.
    $claimFirst = $claimUrl && $claimReceiver;
@endphp
<x-voucher-mail.layout :ticket="$ticket" :heading="$heading" :home="url('/')">
@if ($event === 'following')
<x-voucher-mail.text>{{ __('site.vouchers.activity.following_line', $params) }}</x-voucher-mail.text>
@endif
@if ($claimFirst)
<x-voucher-mail.button :url="$claimUrl">{{ __('site.vouchers.mail.claim_button_receiver') }}</x-voucher-mail.button>
<x-voucher-mail.text>{{ __('site.vouchers.mail.claim_line_receiver') }}</x-voucher-mail.text>
@endif
<x-voucher-mail.button :url="$pageUrl" :line="$claimFirst">{{ __('site.vouchers.activity.button') }}</x-voucher-mail.button>
@if ($claimUrl && ! $claimFirst)
<x-voucher-mail.text>{{ __('site.vouchers.mail.claim_line') }}</x-voucher-mail.text>
<x-voucher-mail.button :url="$claimUrl" line>{{ __('site.vouchers.mail.claim_button') }}</x-voucher-mail.button>
@endif
<x-voucher-mail.text small>{{ __('site.vouchers.activity.why') }} <a href="{{ $stopUrl }}" style="color:#c9c3b8;">{{ __('site.vouchers.activity.stop') }}</a></x-voucher-mail.text>
</x-voucher-mail.layout>
