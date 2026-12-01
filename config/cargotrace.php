<?php

return [
    // Defaults for delay thresholds (hours). Admin can override them in Admin > Settings (stored in DB).
    'delay' => [
        'low_max'     => (int) env('DELAY_LOW_MAX', 6),       // 0 < delay <= low_max       => LOW
        'medium_max'  => (int) env('DELAY_MEDIUM_MAX', 24),   // low_max < delay <= medium  => MEDIUM, above => HIGH
        'alert_hours' => (int) env('DELAY_ALERT_HOURS', 12),  // notify stakeholders when delay >= this
    ],
    'avg_speed_kmh' => (float) env('VESSEL_SPEED_KMH', 32),     // sea freight
    'air_speed_kmh' => (float) env('AIR_SPEED_KMH', 800),       // air freight
    'weather_url'   => env('WEATHER_URL', 'https://api.open-meteo.com/v1/forecast'),
    'geocode_url'   => env('GEOCODE_URL', 'https://nominatim.openstreetmap.org/search'),
    'tomtom_key' => env('TOMTOM_API_KEY'),   // optional: enables a street layer with Indonesian/English labels
    'exchange_url'  => env('EXCHANGE_URL', 'https://open.er-api.com/v6/latest/USD'),   // free, no key; rates by exchangerate-api.com
    // Set to false ONLY on a local dev machine whose PHP has no CA bundle (cURL error 60). Prefer fixing curl.cainfo.
    // CARGOTRACE_CA_BUNDLE = full path of cacert.pem: used directly (no php.ini needed). Otherwise true/false.
    'http_verify'   => env('CARGOTRACE_CA_BUNDLE') ?: (bool) env('CARGOTRACE_HTTP_VERIFY', true),
    'email_notifications' => (bool) env('CARGOTRACE_EMAIL', false),

    // Fallback country -> ISO 4217 currency (a location's own `currency` column wins).
    'country_currency' => [
        'Indonesia' => 'IDR', 'Singapore' => 'SGD', 'Netherlands' => 'EUR', 'Germany' => 'EUR', 'China' => 'CNY', 'UAE' => 'AED',
        'India' => 'INR', 'USA' => 'USD', 'Brazil' => 'BRL', 'Australia' => 'AUD', 'Malaysia' => 'MYR', 'Japan' => 'JPY',
        'United Kingdom' => 'GBP', 'Thailand' => 'THB', 'Saudi Arabia' => 'SAR', 'South Korea' => 'KRW', 'Vietnam' => 'VND',
        'Philippines' => 'PHP', 'France' => 'EUR', 'Italy' => 'EUR', 'Spain' => 'EUR', 'Belgium' => 'EUR', 'Hong Kong' => 'HKD',
        'Taiwan' => 'TWD', 'Turkey' => 'TRY', 'South Africa' => 'ZAR', 'Egypt' => 'EGP', 'Canada' => 'CAD', 'Mexico' => 'MXN',
        'Sri Lanka' => 'LKR', 'Pakistan' => 'PKR', 'Bangladesh' => 'BDT', 'New Zealand' => 'NZD', 'Qatar' => 'QAR', 'Oman' => 'OMR',
        'Switzerland' => 'CHF',
    ],
    'currency_names' => [
        'IDR' => 'Indonesian rupiah', 'SGD' => 'Singapore dollar', 'EUR' => 'Euro', 'CNY' => 'Chinese yuan', 'AED' => 'UAE dirham',
        'INR' => 'Indian rupee', 'USD' => 'US dollar', 'BRL' => 'Brazilian real', 'AUD' => 'Australian dollar', 'MYR' => 'Malaysian ringgit',
        'JPY' => 'Japanese yen', 'GBP' => 'Pound sterling', 'THB' => 'Thai baht', 'SAR' => 'Saudi riyal', 'KRW' => 'South Korean won',
        'VND' => 'Vietnamese dong', 'PHP' => 'Philippine peso', 'HKD' => 'Hong Kong dollar', 'TWD' => 'New Taiwan dollar',
        'TRY' => 'Turkish lira', 'ZAR' => 'South African rand', 'EGP' => 'Egyptian pound', 'CAD' => 'Canadian dollar',
        'MXN' => 'Mexican peso', 'LKR' => 'Sri Lankan rupee', 'PKR' => 'Pakistani rupee', 'BDT' => 'Bangladeshi taka',
        'NZD' => 'New Zealand dollar', 'QAR' => 'Qatari riyal', 'OMR' => 'Omani rial', 'CHF' => 'Swiss franc',
    ],
];
