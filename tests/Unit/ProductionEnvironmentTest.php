<?php

namespace Tests\Unit;

use App\Support\ProductionEnvironment;
use PHPUnit\Framework\TestCase;

class ProductionEnvironmentTest extends TestCase
{
    public function test_it_accepts_a_hardened_production_configuration(): void
    {
        $this->assertSame([], ProductionEnvironment::violations($this->safeConfiguration()));
    }

    public function test_it_rejects_insecure_defaults_without_disclosing_values(): void
    {
        $config = $this->safeConfiguration();
        $config['app']['debug'] = true;
        $config['app']['key'] = '';
        $config['app']['url'] = 'http://localhost';
        $config['database']['username'] = 'root';
        $config['database']['password'] = '';
        $config['cors_origins'] = ['*'];
        $config['session']['secure'] = false;
        $config['log_level'] = 'debug';
        $config['reverb']['key'] = 'remarket-local-key';
        $config['reverb']['secret'] = 'private-test-secret';
        $config['reverb']['app_id'] = 'remarket-local';
        $config['reverb']['options']['scheme'] = 'http';
        $config['reverb']['allowed_origins'] = ['*'];

        $errors = ProductionEnvironment::violations($config);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('APP_DEBUG', implode(' ', $errors));
        $this->assertStringContainsString('APP_KEY', implode(' ', $errors));
        $this->assertStringContainsString('CORS_ALLOWED_ORIGINS', implode(' ', $errors));
        $this->assertStringNotContainsString('private-test-secret', implode(' ', $errors));
    }

    public function test_it_rejects_development_database_credentials_and_http_cors_origins(): void
    {
        $config = $this->safeConfiguration();
        $config['database']['username'] = 'sail';
        $config['database']['password'] = 'password';
        $config['cors_origins'] = ['http://localhost:3000'];

        $errors = ProductionEnvironment::violations($config);

        $this->assertStringContainsString(
            'Production database credentials',
            implode(' ', $errors),
        );
        $this->assertStringContainsString('CORS_ALLOWED_ORIGINS', implode(' ', $errors));
    }

    public function test_it_rejects_localhost_production_urls_and_reverb_origins(): void
    {
        $config = $this->safeConfiguration();
        $config['app']['url'] = 'https://localhost';
        $config['cors_origins'] = ['https://localhost:3000'];
        $config['reverb']['allowed_origins'] = ['127.0.0.1'];

        $errors = ProductionEnvironment::violations($config);

        $this->assertContains('APP_URL must use a non-local HTTPS URL.', $errors);
        $this->assertContains(
            'CORS_ALLOWED_ORIGINS must contain explicit HTTPS origins and cannot contain *.',
            $errors,
        );
        $this->assertContains(
            'Reverb requires unique credentials, HTTPS, and explicit allowed origins.',
            $errors,
        );
    }

    public function test_it_rejects_firebase_credentials_inside_the_public_directory(): void
    {
        $publicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'remarket-public-'.bin2hex(random_bytes(6));
        mkdir($publicPath);
        $credentialPath = $publicPath.DIRECTORY_SEPARATOR.'firebase.json';
        file_put_contents($credentialPath, '{}');

        try {
            $config = $this->safeConfiguration();
            $config['firebase_credentials'] = $credentialPath;
            $config['public_path'] = $publicPath;

            $errors = ProductionEnvironment::violations($config);

            $this->assertContains(
                'Firebase service-account credentials must be outside the public directory.',
                $errors,
            );
        } finally {
            unlink($credentialPath);
            rmdir($publicPath);
        }
    }

    private function safeConfiguration(): array
    {
        return [
            'app' => [
                'debug' => false,
                'key' => 'base64:'.base64_encode(str_repeat('a', 32)),
                'cipher' => 'AES-256-CBC',
                'url' => 'https://api.example.test',
            ],
            'database' => [
                'connection' => 'mysql',
                'host' => 'mysql.example.test',
                'database' => 'remarket',
                'username' => 'remarket_app',
                'password' => 'test-only-password',
            ],
            'cors_origins' => ['https://market.example.test'],
            'session' => [
                'secure' => true,
                'http_only' => true,
                'encrypt' => true,
                'same_site' => 'lax',
            ],
            'log_level' => 'info',
            'broadcast' => 'reverb',
            'reverb' => [
                'key' => 'remarket-production-key',
                'secret' => 'test-only-reverb-secret',
                'app_id' => 'remarket-production',
                'options' => ['scheme' => 'https'],
                'allowed_origins' => ['market.example.test'],
            ],
            'firebase_credentials' => null,
            'public_path' => sys_get_temp_dir(),
        ];
    }
}
