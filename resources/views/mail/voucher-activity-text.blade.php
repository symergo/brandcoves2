@php(app()->setLocale($language))
{!! $heading !!}

@if ($event === 'following')
{!! __('site.vouchers.activity.following_line', $params) !!}

@endif
{!! __('site.vouchers.activity.button') !!}: {!! $pageUrl !!}

@if ($claimUrl)
{!! __($claimReceiver ? 'site.vouchers.mail.claim_line_receiver' : 'site.vouchers.mail.claim_line') !!}
{!! __($claimReceiver ? 'site.vouchers.mail.claim_button_receiver' : 'site.vouchers.mail.claim_button') !!}: {!! $claimUrl !!}

@endif
{!! __('site.vouchers.activity.why') !!}
{!! __('site.vouchers.activity.stop') !!}: {!! $stopUrl !!}
