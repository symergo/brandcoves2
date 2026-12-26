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

<small>{{ __('site.vouchers.activity.why') }} [{{ __('site.vouchers.activity.stop') }}]({{ $stopUrl }})</small>
</x-mail::message>
