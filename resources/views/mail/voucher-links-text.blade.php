@php(app()->setLocale($language))
{!! __('site.vouchers.mail.heading', ['name' => $toName]) !!}

{!! __('site.vouchers.mail.giver_line') !!}
{!! $giverUrl !!}

{!! __('site.vouchers.mail.receiver_line', ['name' => $toName]) !!}
{!! $receiverUrl !!}

@if ($claimUrl)
{!! __('site.vouchers.mail.claim_line') !!}
{!! __('site.vouchers.mail.claim_button') !!}: {!! $claimUrl !!}

@endif
@if ($stopUrl)
{!! __('site.vouchers.activity.why') !!}
{!! __('site.vouchers.activity.stop') !!}: {!! $stopUrl !!}
@else
{!! __('site.vouchers.mail.not_you') !!}
@endif
