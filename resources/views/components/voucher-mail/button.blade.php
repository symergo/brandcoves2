@props(['url', 'line' => false])
{{-- vc-btn-red, or vc-btn-line for the second choice. --}}
<tr><td style="padding:18px 0 0;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
<td align="center" bgcolor="{{ $line ? '#1b1a17' : '#d32f2f' }}" style="background-color:{{ $line ? '#1b1a17' : '#d32f2f' }};border:1.5px solid {{ $line ? '#66635c' : '#d32f2f' }};border-radius:3px;">
<a href="{{ $url }}" style="display:block;padding:17px 16px;font-family:Inter,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:17px;line-height:20px;font-weight:700;color:{{ $line ? '#f2efe9' : '#ffffff' }};text-decoration:none;">{{ $slot }}</a>
</td></tr></table>
</td></tr>
