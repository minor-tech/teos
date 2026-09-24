<?php

// tests/Unit/PhoneNumberTest.php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function validNumbers(): array
    {
        return [
            '07 local' => ['0712345678', '+254712345678', '0712345678'],
            '01 local' => ['0110345678', '+254110345678', '0110345678'],
            '2547' => ['254712345678', '+254712345678', '0712345678'],
            '2541' => ['254110345678', '+254110345678', '0110345678'],
            '+2547' => ['+254712345678', '+254712345678', '0712345678'],
            '+2541' => ['+254110345678', '+254110345678', '0110345678'],
            'spaces' => ['0712 345 678', '+254712345678', '0712345678'],
            'dashes' => ['0712-345-678', '+254712345678', '0712345678'],
            'brackets and spaces' => ['+254 (712) 345 678', '+254712345678', '0712345678'],
            'surrounding whitespace' => ['  0712345678  ', '+254712345678', '0712345678'],
        ];
    }

    #[DataProvider('validNumbers')]
    public function test_valid_numbers_are_normalised_and_displayed(string $input, string $stored, string $display): void
    {
        $this->assertSame($stored, PhoneNumber::normalise($input));
        $this->assertSame($display, PhoneNumber::display($input));
        $this->assertTrue(PhoneNumber::isValid($input));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidNumbers(): array
    {
        return [
            'empty' => [''],
            'spaces only' => ['   '],
            'letters' => ['07abcdefgh'],
            'letters mixed in' => ['0712a45678'],
            'too short' => ['071234567'],
            'too long' => ['07123456789'],
            'nine digits without 0' => ['712345678'],
            '0 after +254' => ['+2540712345678'],
            '0 after 254' => ['2540712345678'],
            'wrong local prefix 08' => ['0812345678'],
            'wrong local prefix 02 (landline)' => ['0201234567'],
            'another country code' => ['+255712345678'],
            'double plus' => ['++254712345678'],
            'plus without country code' => ['+0712345678'],
            '254 too short' => ['25471234567'],
            '+254 too long' => ['+2547123456789'],
            'dots are not accepted' => ['0712.345.678'],
        ];
    }

    #[DataProvider('invalidNumbers')]
    public function test_invalid_numbers_are_rejected(string $input): void
    {
        $this->assertNull(PhoneNumber::normalise($input));
        $this->assertNull(PhoneNumber::display($input));
        $this->assertFalse(PhoneNumber::isValid($input));
    }

    public function test_null_is_rejected(): void
    {
        $this->assertNull(PhoneNumber::normalise(null));
        $this->assertFalse(PhoneNumber::isValid(null));
    }
}
