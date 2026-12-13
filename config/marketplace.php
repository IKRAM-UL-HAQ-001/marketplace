<?php

return [
    // Public site languages. The first entry is the default for visitors
    // whose browser does not express a preference.
    'locales' => ['az', 'en'],
    'default_locale' => 'az',
    'locale_names' => ['az' => 'Azərbaijan', 'en' => 'English'],

    'currency' => 'AZN',
    'currency_symbol' => '₼',

    // Guests may page through this many pages of listings before the
    // sign-up wall appears. Signed-in members are not limited.
    'guest_page_limit' => (int) env('MARKETPLACE_GUEST_PAGE_LIMIT', 3),
    'per_page' => 16,

    'max_images' => 8,
    'max_image_kb' => 8192,
    'upload_disk' => env('IMAGE_UPLOAD_DISK', 'public'),

    'conditions' => ['new', 'like_new', 'good', 'fair', 'for_parts'],

    // Days an active listing stays visible before it expires.
    'listing_lifetime_days' => 60,

    // false = listings go live immediately and are moderated after the fact
    // through reports; true = every listing waits for admin approval.
    'require_approval' => (bool) env('MARKETPLACE_REQUIRE_APPROVAL', false),

    // One visitor counts as one view of a listing per this window.
    'view_dedupe_minutes' => 30,

    // Azerbaijan phone numbers are stored as +994XXXXXXXXX.
    'phone_country_code' => '994',

    // Personalisation: how fast old interest fades (half-life in days).
    'interest_half_life_days' => 14,
];
