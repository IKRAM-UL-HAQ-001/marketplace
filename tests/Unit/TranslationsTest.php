<?php

namespace Tests\Unit;

use App\Http\Controllers\ContactController;
use App\Models\Listing;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationsTest extends TestCase
{
    /** Files that are intentionally partial in Azerbaijani (missing keys fall back to English). */
    private const PARTIAL = ['validation'];

    public function test_every_english_key_exists_in_azerbaijani_and_vice_versa(): void
    {
        foreach (File::files(base_path('lang/en')) as $file) {
            $group = $file->getFilenameWithoutExtension();
            if (in_array($group, self::PARTIAL, true)) {
                continue;
            }

            $en = array_keys(Arr::dot(require $file->getPathname()));
            $azPath = base_path("lang/az/{$group}.php");
            $this->assertFileExists($azPath, "Missing Azerbaijani file for [{$group}]");
            $az = array_keys(Arr::dot(require $azPath));

            $this->assertSame([], array_values(array_diff($en, $az)), "[{$group}] keys missing in az");
            $this->assertSame([], array_values(array_diff($az, $en)), "[{$group}] keys missing in en");
        }
    }

    public function test_every_translation_key_used_in_the_code_exists(): void
    {
        $roots = [resource_path('views'), app_path()];
        $used = [];

        foreach ($roots as $root) {
            foreach (File::allFiles($root) as $file) {
                preg_match_all("/(?<![\w>])(?:__|t|trans)\(\s*'([a-z_]+\.[a-z0-9_.]+)'/i", File::get($file->getPathname()), $matches);
                foreach ($matches[1] as $key) {
                    $used[$key] = $file->getRelativePathname();
                }
            }
        }

        $this->assertNotEmpty($used);

        foreach (['en', 'az'] as $locale) {
            app()->setLocale($locale);
            foreach ($used as $key => $where) {
                // Dynamic prefixes such as "listings.conditions." are concatenated at runtime; skip those.
                if (str_ends_with($key, '.')) {
                    continue;
                }
                $this->assertNotSame($key, __($key), "Missing [{$locale}] translation for [{$key}] used in {$where}");
            }
        }
    }

    public function test_dynamic_translation_groups_are_complete(): void
    {
        $dynamic = [
            'listings.conditions' => config('marketplace.conditions'),
            'listings.sorts' => ['new', 'price_asc', 'price_desc', 'popular'],
            'seller.status' => ['active', 'pending', 'rejected', 'expired', 'sold', 'removed'],
            'listings.status_notice' => Listing::STATUSES,
            'contact.reasons' => ContactController::COMPLAINT_REASONS,
        ];

        foreach (['en', 'az'] as $locale) {
            app()->setLocale($locale);
            foreach ($dynamic as $group => $keys) {
                foreach ($keys as $key) {
                    $this->assertNotSame("{$group}.{$key}", __("{$group}.{$key}"), "[{$locale}] {$group}.{$key}");
                }
            }
            foreach (['privacy', 'terms', 'cookies', 'compliance'] as $page) {
                $this->assertIsArray(__("legal.{$page}"));
            }
            foreach ([403, 404, 419, 429, 500, 503] as $code) {
                $this->assertIsArray(__("errors.{$code}"));
            }
        }
    }
}
