@props(['small' => false])
<tr><td style="padding:{{ $small ? '24px' : '14px' }} 0 0;font-family:Inter,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:{{ $small ? '13px' : '17px' }};line-height:{{ $small ? '19px' : '25px' }};color:{{ $small ? '#9c968c' : '#c9c3b8' }};word-break:break-word;">{{ $slot }}</td></tr>
