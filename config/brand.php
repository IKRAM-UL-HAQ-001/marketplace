<?php

/*
|--------------------------------------------------------------------------
| Brand
|--------------------------------------------------------------------------
|
| Every place that prints the product name (header, footer, emails, meta
| tags, PWA manifest, admin panel, legal pages) reads it from here, so the
| working name can be changed globally with a single environment variable.
|
| The logo is the SVG at resources/views/components/logo.blade.php and the
| PWA icons live in public/icons (regenerate them with `php artisan brand:icons`).
|
*/

return [
    'name' => env('BRAND_NAME', 'Marketplace'),

    // Registered legal entity shown on the legal pages. Replace before launch.
    'legal_name' => env('BRAND_LEGAL_NAME', 'Marketplace LLC'),
    'legal_address' => env('BRAND_LEGAL_ADDRESS', 'Baku, Azerbaijan'),
    'tax_id' => env('BRAND_TAX_ID'),

    'email' => env('BRAND_EMAIL', 'hello@marketplace.example'),
    'support_email' => env('BRAND_SUPPORT_EMAIL', env('BRAND_EMAIL', 'support@marketplace.example')),
    'phone' => env('BRAND_PHONE'),

    // PWA / browser chrome colours (match resources/css/app.css tokens).
    'theme_color' => '#B3173A',
    'background_color' => '#F4EDE1',
];
