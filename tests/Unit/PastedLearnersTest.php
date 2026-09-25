<?php

// tests/Unit/PastedLearnersTest.php

namespace Tests\Unit;

use App\Enums\Gender;
use App\Support\Learners\LearnerNames;
use App\Support\Learners\PastedLearners;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PastedLearnersTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function lines(): array
    {
        return [
            'number name gender' => ['0457 Amani Otieno F', '0457', 'Amani Otieno', 'F'],
            'name number gender' => ['Amani Otieno 0457 female', '0457', 'Amani Otieno', 'female'],
            'gender first' => ['M 0458 Brian Kiprop', '0458', 'Brian Kiprop', 'M'],
            'numbered list' => ['12. 0458 Brian Kiprop', '0458', 'Brian Kiprop', ''],
            'serial then number' => ['3 0458 Brian Kiprop Boy', '0458', 'Brian Kiprop', 'Boy'],
            'commas' => ['Wanjiru Kamau, 0459, Girl', '0459', 'Wanjiru Kamau', 'Girl'],
            'tabs from Excel' => ["1\t0459\tWANJIRU\tKAMAU\tF", '0459', 'WANJIRU KAMAU', 'F'],
            'slash number' => ['2023/045 Amani Otieno', '2023/045', 'Amani Otieno', ''],
            'name only' => ['Amani Otieno', '', 'Amani Otieno', ''],
        ];
    }

    #[DataProvider('lines')]
    public function test_each_common_way_of_typing_a_learner_is_read(string $line, string $admission, string $name, string $gender): void
    {
        $row = PastedLearners::parse($line)[0];

        $this->assertSame([$admission, $name, $gender], [$row['admission_number'], $row['full_name'], $row['gender']]);
    }

    public function test_blank_lines_are_skipped_and_line_numbers_kept(): void
    {
        $rows = PastedLearners::parse("0457 Amani Otieno\n\n   \n0458 Brian Kiprop\r\n");

        $this->assertSame([1, 4], array_column($rows, 'line'));
    }

    public function test_names_are_tidied_and_split(): void
    {
        $this->assertSame('Amani Achieng Otieno', LearnerNames::tidy('  AMANI   ACHIENG OTIENO '));
        $this->assertSame('McDonald Wafula', LearnerNames::tidy('McDonald Wafula'));
        $this->assertSame(['first_name' => 'Amani', 'middle_name' => 'Achieng Njeri', 'last_name' => 'Otieno'], LearnerNames::split('Amani Achieng Njeri Otieno'));
        $this->assertSame(['first_name' => 'Amani', 'middle_name' => 'Achieng', 'last_name' => 'Otieno'], LearnerNames::split('Otieno Amani Achieng', surnameFirst: true));
        $this->assertSame(['first_name' => 'Amani', 'middle_name' => '', 'last_name' => ''], LearnerNames::split('Amani'));
        $this->assertSame(Gender::Female, LearnerNames::gender('G'));
        $this->assertSame(Gender::Male, LearnerNames::gender(' Male. '));
        $this->assertNull(LearnerNames::gender('X'));
    }
}
