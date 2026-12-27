@props(['ticket' => [], 'heading', 'home'])
{{--
    The voucher mails look like the voucher pages (owner, 2026-12-27): the dark
    table, the paper ticket, chalk text, square buttons. Colours and shapes come
    from the .vc styles in resources/css/app.css.

    Written for mail programs: tables and inline styles only, no pictures (they
    are often blocked). Barlow Condensed loads in Apple Mail; Gmail and Outlook
    show Arial Narrow or Arial, so the name is sized to fit in Arial.
--}}
@php
    $table = '#1b1a17';
    $ink = '#14130f';
    $chalk = '#f2efe9';
    $sans = "Inter,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    $condensed = "'Barlow Condensed','Arial Narrow',Arial,sans-serif";
    $longest = max(1, ...array_map(mb_strlen(...), preg_split('/\s+/u', $ticket['name'] ?? '') ?: ['']));
    $size = (int) max(26, min(84, floor(262 / (0.74 * $longest))));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<meta name="supported-color-schemes" content="dark">
<title>{{ $heading }}</title>
<style>
@font-face { font-family: 'Barlow Condensed'; font-weight: 800; src: url('{{ url('/fonts/mail/barlow-condensed-800.woff2') }}') format('woff2'); }
:root { color-scheme: dark; }
</style>
</head>
<body style="margin:0;padding:0;background-color:{{ $table }};" bgcolor="{{ $table }}">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="{{ $table }}" style="background-color:{{ $table }};">
<tr><td align="center" style="padding:20px 16px 32px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:408px;">
<tr><td style="padding:0 0 20px;font-family:{{ $sans }};font-size:18px;font-weight:800;"><a href="{{ $home }}" style="color:{{ $chalk }};text-decoration:none;">GiftCoves</a></td></tr>
@if ($ticket !== [])
<tr><td bgcolor="{{ $ticket['paper'] }}" style="background-color:{{ $ticket['paper'] }};padding:9px 9px 0;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1.5px solid {{ $ink }};border-bottom:0;">
<tr>
<td style="padding:14px 0 0 15px;font-family:{{ $sans }};font-size:13px;font-weight:600;color:{{ $ink }};">GiftCoves</td>
<td align="right" style="padding:14px 15px 0 0;font-family:{{ $sans }};font-size:13px;font-weight:600;color:{{ $ink }};">{{ $ticket['code'] }}</td>
</tr>
<tr><td colspan="2" style="padding:56px 15px 0;font-family:{{ $sans }};font-size:17px;font-weight:600;color:{{ $ink }};">{{ $ticket['for'] }}</td></tr>
<tr><td colspan="2" style="padding:2px 15px 14px;font-family:{{ $condensed }};font-size:{{ $size }}px;line-height:{{ (int) round($size * 0.95) }}px;font-weight:800;text-transform:uppercase;letter-spacing:-0.01em;color:{{ $ink }};word-break:break-word;">{{ $ticket['name'] }}</td></tr>
<tr><td colspan="2" style="padding:0 15px 14px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1.5px solid {{ $ink }};"><tr>
<td valign="top" style="padding:10px 8px 0 0;font-family:{{ $sans }};font-size:15px;font-weight:600;color:{{ $ink }};">{{ $ticket['from'] }}</td>
<td valign="top" align="right" style="padding:10px 0 0;font-family:{{ $sans }};font-size:15px;font-weight:600;color:{{ $ink }};">{{ $ticket['date'] }}</td>
</tr></table>
</td></tr>
</table>
</td></tr>
<tr><td bgcolor="{{ $ticket['paper'] }}" style="background-color:{{ $ticket['paper'] }};padding:0 18px;"><div style="border-top:5px dotted {{ $table }};height:0;font-size:0;line-height:0;">&nbsp;</div></td></tr>
<tr><td bgcolor="{{ $ticket['paper'] }}" style="background-color:{{ $ticket['paper'] }};padding:0 9px 9px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1.5px solid {{ $ink }};border-top:0;"><tr>
<td style="padding:18px 15px;font-family:{{ $condensed }};font-size:30px;line-height:30px;font-weight:800;text-transform:uppercase;letter-spacing:-0.01em;color:{{ $ink }};">{{ $ticket['status'] }}</td>
</tr></table>
</td></tr>
@endif
<tr><td style="padding:28px 0 0;font-family:{{ $condensed }};font-size:34px;line-height:36px;font-weight:800;text-transform:uppercase;letter-spacing:-0.01em;color:{{ $chalk }};word-break:break-word;">{{ $heading }}</td></tr>
{{ $slot }}
<tr><td align="center" style="padding:28px 0 0;font-family:{{ $sans }};font-size:12px;line-height:18px;color:#9c968c;">{{ __('site.vouchers.ticket.disclaimer') }}</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
