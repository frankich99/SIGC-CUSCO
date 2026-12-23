@props(['url'])
<tr>
<td class="header" style="background-color: #1b4d63; background-image: linear-gradient(135deg, #153542 0%, #296d88 60%, #3484a5 100%); border-bottom: 4px solid #38bdf8; padding: 22px 24px;">
<a href="{{ $url }}" style="display: inline-block; color: #ffffff; text-decoration: none;">
@if (trim($slot) === 'Laravel')
SIGC-MDSJ
@else
{!! $slot !!}
@endif
</a>
<div style="font-size: 11px; color: #bae6fd; margin-top: 4px; font-weight: 600;">Municipalidad Distrital de San Jerónimo &middot; Cusco</div>
</td>
</tr>
