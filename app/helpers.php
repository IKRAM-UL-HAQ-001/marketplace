<?php

use App\Support\Text;
use Illuminate\Support\Facades\Storage;

if (! function_exists('brand')) {
    /** The product name, configured once in config/brand.php. */
    function brand(): string
    {
        return (string) config('brand.name');
    }
}

if (! function_exists('t')) {
    /** Translate a key; ":brand" is always available inside the string. */
    function t(string $key, array $replace = []): string
    {
        return (string) __($key, ['brand' => brand(), ...$replace]);
    }
}

if (! function_exists('money')) {
    /** 1 250 ₼ — Azerbaijani style, no decimals unless needed. */
    function money(float|int|string|null $amount): string
    {
        $amount = (float) $amount;
        $decimals = floor($amount) === $amount ? 0 : 2;

        return number_format($amount, $decimals, ',', ' ').' '.config('marketplace.currency_symbol');
    }
}

if (! function_exists('upload_url')) {
    /** Public URL for a file stored on the configured upload disk. */
    function upload_url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk(config('marketplace.upload_disk'))->url($path);
    }
}

if (! function_exists('locale_url')) {
    /** The current page, in another language (swaps the /az or /en prefix). */
    function locale_url(string $locale): string
    {
        $request = request();
        $segments = explode('/', ltrim($request->path(), '/'));

        if (in_array($segments[0] ?? '', config('marketplace.locales'), true)) {
            $segments[0] = $locale;
        } else {
            array_unshift($segments, $locale);
        }

        $query = $request->query();

        return url('/'.implode('/', array_filter($segments, fn ($s) => $s !== '')))
            .($query ? '?'.http_build_query($query) : '');
    }
}

if (! function_exists('fold')) {
    /** Accent-folded lowercase text, so "gence" finds "Gəncə". */
    function fold(?string $text): string
    {
        return Text::fold($text);
    }
}

if (! function_exists('t_str')) {
    /** Replace :brand inside a string that was already translated (e.g. an array item). */
    function t_str(string $text): string
    {
        return str_replace(':brand', brand(), $text);
    }
}
