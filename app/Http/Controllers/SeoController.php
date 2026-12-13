<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Support\Catalog;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml', 600, function () {
            $locales = config('marketplace.locales');
            $base = rtrim(config('app.url'), '/');
            $urls = [];

            $add = function (string $path, ?string $lastmod = null, string $freq = 'weekly', string $priority = '0.5') use (&$urls, $locales, $base) {
                $alternates = [];
                foreach ($locales as $l) {
                    $alternates[$l] = $base.'/'.$l.$path;
                }
                foreach ($locales as $l) {
                    $urls[] = ['loc' => $alternates[$l], 'alternates' => $alternates, 'lastmod' => $lastmod, 'freq' => $freq, 'priority' => $priority];
                }
            };

            $add('', null, 'daily', '1.0');
            $add('/listings', null, 'hourly', '0.9');
            foreach (['about', 'safety', 'privacy', 'terms', 'cookies', 'compliance', 'contact', 'complaint'] as $page) {
                $add('/'.$page, null, 'monthly', '0.3');
            }
            foreach (Catalog::categories() as $category) {
                $add('/c/'.$category->slug, null, 'daily', '0.7');
            }

            Listing::query()->live()->latest('published_at')->limit(10000)
                ->get(['id', 'slug', 'updated_at'])
                ->each(fn (Listing $l) => $add('/listings/'.$l->id.'-'.$l->slug, $l->updated_at?->toAtomString(), 'weekly', '0.6'));

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $body = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /*/dashboard',
            'Disallow: /*/account',
            'Disallow: /*/saved',
            'Disallow: /*/login',
            'Disallow: /*/register',
            'Disallow: /*/forgot-password',
            'Disallow: /*/reset-password',
            '',
            'Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml',
            '',
        ]);

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function manifest()
    {
        return response()->json([
            'id' => '/',
            'name' => brand().' — '.__('site.manifest_tagline'),
            'short_name' => brand(),
            'description' => t('site.meta_description'),
            'lang' => config('marketplace.default_locale'),
            'start_url' => '/?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => config('brand.background_color'),
            'theme_color' => config('brand.theme_color'),
            'categories' => ['shopping', 'lifestyle'],
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-maskable-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
