@props(['url'])
<tr>
<td class="header">
<a href="{{ config('app.url') }}" style="display: inline-block;">
@if (trim($slot) === 'Bhumis Fashion')
<img src="https://bhumis.com/btms/images/logo.png" class="logo" alt="Bhumis Logo" style="height: 60px;">
{{-- @else
{!! $slot !!} --}}
@endif
</a>
</td>
</tr>
