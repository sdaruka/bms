<x-mail::message>
{{-- Logo --}}
<div style="text-align:center; margin-bottom: 25px;">
    <img src="https://bhumis.com/btms/images/logo.png" alt="Bhumis Logo" style="height:70px; border-radius:5px; box-shadow:0 2px 6px rgba(0,0,0,0.15);">
</div>

{{-- Greeting --}}
@if (! empty($greeting))
# {{ $greeting }}
@else
# Hello {{ $user->name ?? '' }} 🌼
@endif

{{-- Intro --}}
You requested to reset your **Bhumis** account password.  
No worries, it happens! Just click the button below to set a new password:

{{-- Action Button (Branded Green) --}}
<x-mail::button :url="$actionUrl" color="success" style="background:#16a34a; border-radius:8px; padding:14px 28px; font-size:16px; font-weight:bold;">
{{ $actionText }}
</x-mail::button>

This link is valid for **60 minutes**.  
If you didn’t request a password reset, you can safely ignore this email.

---

{{-- Extra Note --}}
<div style="background:#f0fdf4; padding:12px; border-radius:10px; font-size:14px; margin-top:20px;">
🌸 *Tip: Always keep your account details safe. If you need help, our support team is just a message away.*
</div>

{{-- Salutation --}}
With love & care,  
**Team Bhumis** 💖

---

{{-- Footer --}}
<div style="text-align:center; margin-top:30px; font-size:12px; color:#6b7280;">
    © {{ date('Y') }} Bhumis. All rights reserved.<br>
    <a href="https://bhumis.com" style="color:#16a34a; text-decoration:none;">Visit Website</a> | 
    <a href="https://wa.me/919717587083" style="color:#16a34a; text-decoration:none;">WhatsApp Us</a>
</div>

{{-- Subcopy --}}
@isset($actionText)
<x-slot:subcopy>
If you’re having trouble with the **"{{ $actionText }}"** button, copy and paste this URL in your browser:  
<span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
