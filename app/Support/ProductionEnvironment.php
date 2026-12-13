<?php

namespace App\Support;

use LogicException;

/**
 * Refuses to boot a production deployment that still has development
 * defaults. Pure function of its input so it can be unit tested.
 */
final class ProductionEnvironment
{
    public static function assertSafe(): void
    {
        if (! app()->environment('production')) {
            return;
        }

        $connection = config('database.default');

        $violations = self::violations([
            'debug' => config('app.debug'),
            'key' => config('app.key'),
            'url' => config('app.url'),
            'database' => $connection,
            'session' => config('session'),
            'mailer' => config('mail.default'),
            'brand_email' => config('brand.email'),
            'upload_disk' => config('marketplace.upload_disk'),
        ]);

        if ($violations !== []) {
            throw new LogicException('Production configuration rejected: '.implode(' ', $violations));
        }
    }

    /** @return list<string> */
    public static function violations(array $c): array
    {
        $violations = [];

        if (($c['debug'] ?? true) !== false) {
            $violations[] = 'APP_DEBUG must be false.';
        }

        if (blank($c['key'] ?? null)) {
            $violations[] = 'APP_KEY must be generated.';
        }

        $url = parse_url((string) ($c['url'] ?? ''));
        $host = strtolower((string) ($url['host'] ?? ''));
        if (($url['scheme'] ?? null) !== 'https' || $host === '' || self::isLocalHost($host)) {
            $violations[] = 'APP_URL must be a public https:// URL.';
        }

        if (! in_array($c['database'] ?? null, ['mysql', 'mariadb', 'pgsql'], true)) {
            $violations[] = 'Production needs MySQL, MariaDB or PostgreSQL (not SQLite).';
        }

        $session = $c['session'] ?? [];
        if (($session['secure'] ?? false) !== true || ($session['http_only'] ?? false) !== true || ($session['encrypt'] ?? false) !== true) {
            $violations[] = 'Session cookies must be Secure, HttpOnly and encrypted (SESSION_SECURE_COOKIE=true, SESSION_ENCRYPT=true).';
        }

        if (in_array($c['mailer'] ?? 'log', ['log', 'array'], true)) {
            $violations[] = 'Configure a real mail transport so password-reset emails are delivered.';
        }

        $emailDomain = strtolower((string) substr(strrchr((string) ($c['brand_email'] ?? ''), '@') ?: '', 1));
        if ($emailDomain === '' || str_ends_with($emailDomain, '.example') || str_ends_with($emailDomain, '.test') || $emailDomain === 'example.com') {
            $violations[] = 'BRAND_EMAIL must be a real address (shown on legal pages).';
        }

        return $violations;
    }

    private static function isLocalHost(string $host): bool
    {
        return in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.localhost');
    }
}
