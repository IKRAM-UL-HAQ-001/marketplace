<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Cookie consent. Essential cookies (session, CSRF, language) are always set.
 * Everything that remembers what an anonymous visitor looked at — the
 * visitor id used for recommendations — needs the visitor to say "accept all".
 */
final class Consent
{
    public const COOKIE = 'mp_consent';

    public const VISITOR_COOKIE = 'mp_vid';

    public static function answered(Request $request): bool
    {
        return in_array($request->cookie(self::COOKIE), ['all', 'essential'], true);
    }

    public static function personalisation(Request $request): bool
    {
        return $request->cookie(self::COOKIE) === 'all';
    }

    /** The random id behind "recommended for you" for an anonymous visitor. */
    public static function visitorId(Request $request): ?string
    {
        $id = $request->cookie(self::VISITOR_COOKIE);

        return self::personalisation($request) && is_string($id) && preg_match('/^[a-f0-9]{16}$/', $id) ? $id : null;
    }
}
