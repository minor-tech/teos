<?php

// tests/Unit/SchoolNameTest.php

namespace Tests\Unit;

use App\Support\SchoolName;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SchoolNameTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        return [
            'full name' => ['Kamukunji Junior School', 'kamukunji'],
            'capitals and dots' => ['KAMUKUNJI J.S.', 'kamukunji'],
            'short form' => ['kamukunji js', 'kamukunji'],
            'extra spaces and punctuation' => ['  Kamukunji  -  Junior   School ', 'kamukunji'],
            'two-word name kept' => ['St. Mary\'s Mixed Day Secondary', 'st marys'],
            'apostrophe' => ["Our Lady's JSS", 'our ladys'],
            'only ignored words keeps them all' => ['The Junior School', 'the junior school'],
            'numbers kept' => ['Nairobi School 2', 'nairobi 2'],
        ];
    }

    #[DataProvider('names')]
    public function test_names_are_simplified(string $name, string $expected): void
    {
        $this->assertSame($expected, SchoolName::normalise($name));
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function pairs(): array
    {
        return [
            'one letter typo' => ['kamukunji', 'kamukunjj', true],
            'two letter typo' => ['kamukunji', 'kamokunjy', true],
            'one contains the other' => ['kamukunji', 'kamukunji east', true],
            'different schools' => ['kamukunji', 'moi avenue', false],
            'same name is exact, not close' => ['kamukunji', 'kamukunji', false],
            'very short names are not guessed' => ['moi', 'mai', false],
        ];
    }

    #[DataProvider('pairs')]
    public function test_close_names_are_detected(string $a, string $b, bool $close): void
    {
        $this->assertSame($close, SchoolName::isClose($a, $b));
    }
}
