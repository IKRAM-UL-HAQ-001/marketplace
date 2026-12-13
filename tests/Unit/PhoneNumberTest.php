<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhoneNumberTest extends TestCase
{
    #[DataProvider('valid')]
    public function test_it_normalises_azerbaijan_numbers(string $input): void
    {
        $this->assertSame('+994501234567', PhoneNumber::normalize($input));
    }

    public static function valid(): array
    {
        return [['050 123 45 67'], ['0501234567'], ['501234567'], ['+994 50 123 45 67'], ['994501234567'], ['(050) 123-45-67']];
    }

    #[DataProvider('invalid')]
    public function test_it_rejects_bad_numbers(?string $input): void
    {
        $this->assertNull(PhoneNumber::normalize($input));
    }

    public static function invalid(): array
    {
        return [[null], [''], ['abc'], ['12345'], ['+1 202 555 0100 99']];
    }

    public function test_formatting_and_whatsapp_digits(): void
    {
        $this->assertSame('+994 50 123 45 67', PhoneNumber::format('+994501234567'));
        $this->assertSame('994501234567', PhoneNumber::whatsappDigits('+994501234567'));
        $this->assertTrue(PhoneNumber::looksLikePhone('050 123 45 67'));
        $this->assertFalse(PhoneNumber::looksLikePhone('user@example.com'));
    }
}
