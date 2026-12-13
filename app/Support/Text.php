<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Text
{
    /** Lowercase ASCII fold: Gəncə -> gence, İsmayıllı -> ismayilli. */
    public static function fold(?string $text): string
    {
        return Str::lower(Str::ascii(trim((string) $text)));
    }

    /** Collapse whitespace and cut to a length without splitting a word badly. */
    public static function excerpt(?string $text, int $limit = 160): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', (string) $text));

        return Str::limit($clean, $limit, '…');
    }
}
