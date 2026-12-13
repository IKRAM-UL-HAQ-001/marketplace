<?php

namespace Tests\Unit;

use App\Support\ProductionEnvironment;
use PHPUnit\Framework\TestCase;

class ProductionEnvironmentTest extends TestCase
{
    private function good(): array
    {
        return [
            'debug' => false, 'key' => 'base64:abc', 'url' => 'https://market.az', 'database' => 'mysql',
            'session' => ['secure' => true, 'http_only' => true, 'encrypt' => true],
            'mailer' => 'smtp', 'brand_email' => 'hello@market.az',
        ];
    }

    public function test_a_proper_production_config_has_no_violations(): void
    {
        $this->assertSame([], ProductionEnvironment::violations($this->good()));
    }

    public function test_development_defaults_are_rejected(): void
    {
        $bad = ProductionEnvironment::violations([
            'debug' => true, 'key' => '', 'url' => 'http://localhost:8000', 'database' => 'sqlite',
            'session' => ['secure' => false], 'mailer' => 'log', 'brand_email' => 'hello@marketplace.example',
        ]);

        $this->assertCount(7, $bad);
    }
}
