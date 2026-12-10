<?php

namespace App\Support;

use LogicException;

final class ProductionEnvironment
{
    public static function assertSafe(): void
    {
        if (! app()->environment('production')) {
            return;
        }

        $databaseConnection = config('database.default');
        $reverb = config('broadcasting.connections.reverb', []);
        $reverbApp = config('reverb.apps.apps.0', []);

        $violations = self::violations([
            'app' => [
                'debug' => config('app.debug'),
                'key' => config('app.key'),
                'cipher' => config('app.cipher'),
                'url' => config('app.url'),
            ],
            'database' => [
                'connection' => $databaseConnection,
                ...config('database.connections.'.$databaseConnection, []),
            ],
            'cors_origins' => config('cors.allowed_origins', []),
            'sanctum_stateful_domains' => config('sanctum.stateful', []),
            'session' => config('session', []),
            'mail' => config('mail', []),
            'queue' => config('queue', []),
            'upload_disk' => config('services.marketplace_upload_disk'),
            'filesystem_disks' => config('filesystems.disks', []),
            'log_level' => config('logging.channels.single.level'),
            'broadcast' => config('broadcasting.default'),
            'reverb' => [
                ...$reverb,
                'allowed_origins' => $reverbApp['allowed_origins'] ?? [],
            ],
            'firebase_credentials' => config('firebase.projects.app.credentials'),
            'firebase_web' => config('services.firebase.web', []),
            'public_path' => public_path(),
            'require_integrations' => true,
        ]);

        if ($violations !== []) {
            throw new LogicException(
                'Production configuration rejected: '.implode(' ', $violations),
            );
        }
    }

    public static function violations(array $config): array
    {
        $violations = [];
        $app = $config['app'] ?? [];
        $database = $config['database'] ?? [];
        $session = $config['session'] ?? [];
        $mail = $config['mail'] ?? [];

        if (($app['debug'] ?? true) !== false) {
            $violations[] = 'APP_DEBUG must be false.';
        }

        if (! self::isValidApplicationKey(
            $app['key'] ?? null,
            (string) ($app['cipher'] ?? 'AES-256-CBC'),
        )) {
            $violations[] = 'APP_KEY must be a valid generated encryption key.';
        }

        $appUrl = parse_url((string) ($app['url'] ?? ''));
        if (! is_array($appUrl) ||
            ($appUrl['scheme'] ?? null) !== 'https' ||
            empty($appUrl['host']) ||
            self::isLocalHost((string) $appUrl['host']) ||
            (($config['require_integrations'] ?? false) && self::isReservedDomain((string) $appUrl['host']))) {
            $violations[] = 'APP_URL must use a non-local HTTPS URL.';
        }

        if (! in_array($database['connection'] ?? null, ['mysql', 'mariadb'], true) ||
            blank($database['host'] ?? null) ||
            blank($database['database'] ?? null) ||
            blank($database['username'] ?? null) ||
            in_array(strtolower((string) ($database['username'] ?? '')), [
                'root',
                'sail',
                'homestead',
                'laravel',
            ], true) ||
            strlen((string) ($database['password'] ?? '')) < 16 ||
            in_array(strtolower((string) ($database['password'] ?? '')), [
                'password',
                'secret',
                'changeme',
                'your_password',
                'root',
            ], true)) {
            $violations[] = 'Production database credentials must use a dedicated account and strong password.';
        }

        $corsOrigins = $config['cors_origins'] ?? [];
        if (! is_array($corsOrigins) ||
            $corsOrigins === [] ||
            in_array('*', $corsOrigins, true) ||
            collect($corsOrigins)->contains(function ($origin) use ($config): bool {
                if (! is_string($origin)) {
                    return true;
                }

                $parsed = parse_url($origin);

                return ! is_array($parsed) ||
                    ($parsed['scheme'] ?? null) !== 'https' ||
                    blank($parsed['host'] ?? null) ||
                    self::isLocalHost((string) ($parsed['host'] ?? '')) ||
                    (($config['require_integrations'] ?? false) &&
                        self::isReservedDomain((string) ($parsed['host'] ?? ''))) ||
                    isset($parsed['user']) ||
                    isset($parsed['pass']) ||
                    isset($parsed['query']) ||
                    isset($parsed['fragment']) ||
                    ! in_array($parsed['path'] ?? '', ['', '/'], true);
            })) {
            $violations[] = 'CORS_ALLOWED_ORIGINS must contain explicit HTTPS origins and cannot contain *.';
        }

        if (($session['secure'] ?? false) !== true ||
            ($session['http_only'] ?? false) !== true ||
            ($session['encrypt'] ?? false) !== true ||
            ! in_array($session['same_site'] ?? null, ['lax', 'strict'], true)) {
            $violations[] = 'Session cookies must be encrypted, Secure, HttpOnly, and SameSite=Lax or Strict.';
        }

        if (($config['require_integrations'] ?? false) &&
            ! in_array($session['driver'] ?? null, ['database', 'redis'], true)) {
            $violations[] = 'Production sessions must use a shared database or Redis store.';
        }

        if ($config['require_integrations'] ?? false) {
            $appUrl = parse_url((string) ($app['url'] ?? ''));
            $appHost = strtolower((string) ($appUrl['host'] ?? ''));
            $appHost .= isset($appUrl['port']) ? ':'.$appUrl['port'] : '';
            $statefulDomains = array_map(
                fn ($domain) => strtolower(trim((string) $domain)),
                $config['sanctum_stateful_domains'] ?? [],
            );
            if ($appHost === '' || ! in_array($appHost, $statefulDomains, true)) {
                $violations[] = 'SANCTUM_STATEFUL_DOMAINS must include the production app host for cookie authentication.';
            }
        }

        if ($config['require_integrations'] ?? false) {
            if (! in_array($mail['default'] ?? null, ['smtp', 'mailgun', 'ses', 'ses-v2', 'postmark', 'resend'], true)) {
                $violations[] = 'Password reset email requires a configured production mail transport.';
            }

            if (($mail['default'] ?? null) === 'smtp' &&
                (blank($mail['mailers']['smtp']['host'] ?? null) ||
                    self::isLocalHost((string) ($mail['mailers']['smtp']['host'] ?? '')) ||
                    self::isReservedDomain((string) ($mail['mailers']['smtp']['host'] ?? '')))) {
                $violations[] = 'SMTP must point to a configured non-local production mail host.';
            }

            $fromAddress = (string) ($mail['from']['address'] ?? '');
            $fromDomain = strtolower((string) substr(strrchr($fromAddress, '@') ?: '', 1));
            if (! filter_var($fromAddress, FILTER_VALIDATE_EMAIL) ||
                self::isReservedDomain($fromDomain)) {
                $violations[] = 'MAIL_FROM_ADDRESS must use a verified production sender domain.';
            }

            if (! in_array($config['queue']['default'] ?? null, ['database', 'redis', 'sqs', 'beanstalkd'], true)) {
                $violations[] = 'Production queueing must use a durable worker-backed connection.';
            }

            $uploadDisk = $config['upload_disk'] ?? null;
            $disk = is_string($uploadDisk) ? ($config['filesystem_disks'][$uploadDisk] ?? []) : [];
            if (($disk['driver'] ?? null) !== 's3' || blank($disk['bucket'] ?? null)) {
                $violations[] = 'Production marketplace images must use a configured durable object-storage bucket.';
            }
        }

        if (! in_array(
            strtolower((string) ($config['log_level'] ?? '')),
            ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info'],
            true,
        )) {
            $violations[] = 'LOG_LEVEL must not include debug or trace logging.';
        }

        if (($config['require_integrations'] ?? false) && ($config['broadcast'] ?? null) !== 'reverb') {
            $violations[] = 'Production realtime messaging must use the configured Reverb service.';
        }

        if (($config['broadcast'] ?? null) === 'reverb') {
            $reverb = $config['reverb'] ?? [];
            $origins = $reverb['allowed_origins'] ?? [];
            if (($reverb['options']['scheme'] ?? null) !== 'https' ||
                blank($reverb['key'] ?? null) ||
                blank($reverb['secret'] ?? null) ||
                blank($reverb['app_id'] ?? null) ||
                in_array($reverb['key'] ?? null, ['remarket-local-key'], true) ||
                in_array($reverb['secret'] ?? null, ['remarket-local-secret'], true) ||
                in_array($reverb['app_id'] ?? null, ['remarket-local'], true) ||
                ! is_array($origins) ||
                $origins === [] ||
                in_array('*', $origins, true) ||
                collect($origins)->contains(
                    fn ($origin): bool => ! is_string($origin) ||
                        self::isLocalHost($origin) ||
                        (($config['require_integrations'] ?? false) && self::isReservedDomain($origin)),
                )) {
                $violations[] = 'Reverb requires unique credentials, HTTPS, and explicit allowed origins.';
            }
        }

        $credentials = trim((string) ($config['firebase_credentials'] ?? ''));
        $publicPath = (string) ($config['public_path'] ?? '');
        if ($credentials !== '' && ! is_file($credentials)) {
            $violations[] = 'Firebase service-account credentials must reference an existing external file.';
        } elseif ($credentials !== '' && self::isWithinDirectory($credentials, $publicPath)) {
            $violations[] = 'Firebase service-account credentials must be outside the public directory.';
        } elseif ($credentials === '' && ($config['require_integrations'] ?? false)) {
            $violations[] = 'Firebase service-account credentials must reference an existing external file.';
        }

        if ($config['require_integrations'] ?? false) {
            $firebaseWeb = $config['firebase_web'] ?? [];
            foreach (['apiKey', 'authDomain', 'projectId', 'storageBucket', 'messagingSenderId', 'appId', 'vapidKey'] as $key) {
                if (blank($firebaseWeb[$key] ?? null)) {
                    $violations[] = 'Firebase web configuration and the Web Push VAPID key are required for production.';
                    break;
                }
            }
        }

        return $violations;
    }

    private static function isValidApplicationKey(mixed $key, string $cipher): bool
    {
        if (! is_string($key) || $key === '') {
            return false;
        }

        $material = str_starts_with($key, 'base64:')
            ? base64_decode(substr($key, 7), true)
            : $key;
        $requiredLength = str_contains(strtoupper($cipher), '128') ? 16 : 32;

        return is_string($material) && strlen($material) === $requiredLength;
    }

    private static function isWithinDirectory(string $path, string $directory): bool
    {
        $normalizedPath = self::normalizeFilesystemPath($path);
        $normalizedDirectory = self::normalizeFilesystemPath($directory);
        if (DIRECTORY_SEPARATOR === '\\') {
            $normalizedPath = strtolower($normalizedPath);
            $normalizedDirectory = strtolower($normalizedDirectory);
        }
        if (str_starts_with($normalizedPath, $normalizedDirectory)) {
            return true;
        }

        $resolvedPath = realpath($path);
        $resolvedDirectory = realpath($directory);
        if ($resolvedPath === false || $resolvedDirectory === false) {
            return false;
        }

        $resolvedPath = rtrim(str_replace('\\', '/', $resolvedPath), '/').'/';
        $resolvedDirectory = rtrim(str_replace('\\', '/', $resolvedDirectory), '/').'/';

        if (DIRECTORY_SEPARATOR === '\\') {
            $resolvedPath = strtolower($resolvedPath);
            $resolvedDirectory = strtolower($resolvedDirectory);
        }

        return str_starts_with($resolvedPath, $resolvedDirectory);
    }

    private static function normalizeFilesystemPath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        if (! preg_match('/^(?:[A-Za-z]:\/|\/|\/\/)/', $path)) {
            $path = str_replace('\\', '/', getcwd()).'/'.$path;
        }

        if (preg_match('/^[A-Za-z]:\//', $path)) {
            $prefix = substr($path, 0, 3);
            $path = substr($path, 3);
        } elseif (str_starts_with($path, '//')) {
            $prefix = '//';
            $path = substr($path, 2);
        } else {
            $prefix = '/';
            $path = ltrim($path, '/');
        }

        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return $prefix.implode('/', $segments).'/';
    }

    private static function isLocalHost(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));
        if ($host === '::1') {
            return true;
        }

        $parsedHost = parse_url('https://'.$host, PHP_URL_HOST);
        $host = rtrim(strtolower(trim((string) $parsedHost, '[]')), '.');

        return in_array($host, [
            'localhost',
            'localhost.localdomain',
            '127.0.0.1',
            '::1',
            '0.0.0.0',
        ], true) || str_ends_with($host, '.localhost');
    }

    private static function isReservedDomain(string $host): bool
    {
        $host = rtrim(strtolower(trim($host, '[]')), '.');

        return in_array($host, ['localhost', 'example.com', 'example.org', 'example.net', 'invalid', 'test'], true) ||
            str_ends_with($host, '.example.com') ||
            str_ends_with($host, '.example.org') ||
            str_ends_with($host, '.example.net') ||
            str_ends_with($host, '.localhost') ||
            str_ends_with($host, '.invalid') ||
            str_ends_with($host, '.test');
    }
}
