<?php

if (!function_exists('btms_public_path')) {
    function btms_public_path($path = '') {
        // Use env variable if set, fallback to hardcoded path
        $basePublicPath = env('BTMS_PUBLIC_PATH', base_path('../public_html/btms'));

        return rtrim($basePublicPath, '/') . ($path ? '/' . ltrim($path, '/') : '');
    }
}

if (!function_exists('format_phone_for_whatsapp')) {
    /**
     * Format phone number for WhatsApp API (international format without +).
     * Uses the user's country_code if available, defaults to 91 (India).
     */
    function format_phone_for_whatsapp(?string $phone, ?string $countryCode = null): string
    {
        if (!$phone) {
            return '';
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);

        // If already starts with country code, use as-is
        if ($countryCode && strlen($digits) > strlen($countryCode) && substr($digits, 0, strlen($countryCode)) === $countryCode) {
            return $digits;
        }

        // Prepend country code (default 91 for India)
        $cc = $countryCode ?? '91';
        return $cc . $digits;
    }
}