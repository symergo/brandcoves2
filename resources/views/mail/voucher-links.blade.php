@php
    app()->setLocale($language);
@endphp
<x-voucher-mail.layout :ticket="$ticket" :heading="__('site.vouchers.mail.heading', ['name' => $toName])" :home="url('/')">
<x-voucher-mail.text>{{ __('site.vouchers.mail.giver_line') }}</x-voucher-mail.text>
<x-voucher-mail.button :url="$giverUrl">{{ __('site.vouchers.mail.giver_button') }}</x-voucher-mail.button>
<x-voucher-mail.text>{{ __('site.vouchers.mail.receiver_line', ['name' => $toName]) }}<br><a href="{{ $receiverUrl }}" style="color:#ffd60a;">{{ $receiverUrl }}</a></x-voucher-mail.text>
@if ($claimUrl)
<x-voucher-mail.text>{{ __('site.vouchers.mail.claim_line') }}</x-voucher-mail.text>
<x-voucher-mail.button :url="$claimUrl" line>{{ __('site.vouchers.mail.claim_button') }}</x-voucher-mail.button>
@endif
@if ($stopUrl)
<x-voucher-mail.text small>{{ __('site.vouchers.activity.why') }} <a href="{{ $stopUrl }}" style="color:#c9c3b8;">{{ __('site.vouchers.activity.stop') }}</a></x-voucher-mail.text>
@else
<x-voucher-mail.text small>{{ __('site.vouchers.mail.not_you') }}</x-voucher-mail.text>
@endif
</x-voucher-mail.layout>
