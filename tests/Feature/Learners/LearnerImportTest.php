<?php

// tests/Feature/Learners/LearnerImportTest.php

namespace Tests\Feature\Learners;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Learner;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Curriculum\SimpleXlsx;
use App\Support\Learners\LearnerSheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LearnerImportTest extends TestCase
{
    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    private function addClass(array $input = []): SchoolClass
    {
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026, ...$input])->assertOk();

        return SchoolClass::acrossSchools()->latest('id')->firstOrFail();
    }

    private function paste(SchoolClass $class, string $list, array $input = []): TestResponse
    {
        return $this->postJson(route('learners.import.paste'), ['class_id' => $class->id, 'list' => $list, ...$input]);
    }

    /**
     * @param  list<list<string|int>>  $rows
     */
    private function xlsx(array $rows, string $name = 'class.xlsx'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'teos').'.xlsx';
        SimpleXlsx::write($path, $rows);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function csv(string $content, string $name = 'class.csv'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'teos');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, 'text/csv', null, true);
    }

    private function upload(SchoolClass $class, UploadedFile $file): TestResponse
    {
        return $this->post(route('learners.import.upload'), ['class_id' => $class->id, 'file' => $file], ['Accept' => 'application/json']);
    }

    /**
     * The rows as the review screen shows them, posted back unchanged and all ticked.
     *
     * @param  array<int, array<string, string>>  $changes  row index => field => value
     * @return array<int, array<string, string>>
     */
    private function reviewedRows(array $changes = []): array
    {
        $html = $this->get(route('learners.import.review'))->assertOk()->getContent();
        preg_match_all('/name="rows\[(\d+)\]\[(\w+)\]"(?:[^>]*value="([^"]*)")?/', $html, $inputs, PREG_SET_ORDER);
        preg_match_all('/<select name="rows\[(\d+)\]\[(\w+)\]".*?<\/select>/s', $html, $selects, PREG_SET_ORDER);

        $rows = [];
        foreach ($inputs as $match) {
            $rows[(int) $match[1]][$match[2]] = html_entity_decode($match[3] ?? '', ENT_QUOTES);
        }
        foreach ($selects as $match) {
            preg_match('/<option value="([^"]*)" selected>/', $match[0], $selected);
            $rows[(int) $match[1]][$match[2]] = $selected[1] ?? '';
        }

        foreach ($changes as $index => $fields) {
            $rows[$index] = [...$rows[$index], ...$fields];
        }

        return $rows;
    }

    private function confirm(array $rows): TestResponse
    {
        return $this->postJson(route('learners.import.confirm'), ['rows' => $rows]);
    }

    /**
     * @return Collection<int, Learner>
     */
    private function learners(): Collection
    {
        return Learner::acrossSchools()->with('currentClass')->orderBy('id')->get();
    }

    // --- Pasting -----------------------------------------------------------------------------

    public function test_a_pasted_list_is_read_reviewed_and_saved_into_the_class(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();

        $this->get(route('learners.import', ['class' => $class->id]))->assertOk()->assertSee(__('learners.import.paste_label'));

        $this->paste($class, "0457 Amani Achieng Otieno F\n\n1. 0458  BRIAN KIPROP  m\nWanjiru Kamau, 0459, Girl\n")
            ->assertOk()
            ->assertJson(['redirect' => route('learners.import.review')]);

        $this->get(route('learners.import.review'))->assertOk()
            ->assertSee('Grade 7 East, 2026')
            ->assertSee('value="Brian"', false)
            ->assertSee('value="Kiprop"', false)
            ->assertSee(trans_choice('learners.import.save', 3, ['count' => 3]));

        $this->assertSame(0, Learner::acrossSchools()->count(), 'Nothing is saved before the teacher confirms.');

        $this->confirm($this->reviewedRows())->assertOk()->assertJson(['redirect' => route('learners.index', ['class' => $class->id])]);

        $learners = $this->learners();
        $this->assertSame(['0457', '0458', '0459'], $learners->pluck('admission_number')->all());
        $this->assertSame(['Amani', 'Brian', 'Wanjiru'], $learners->pluck('first_name')->all());
        $this->assertSame(['Achieng', null, null], $learners->pluck('middle_name')->all());
        $this->assertSame(['Otieno', 'Kiprop', 'Kamau'], $learners->pluck('last_name')->all());
        $this->assertSame(['female', 'male', 'female'], $learners->pluck('gender')->map->value->all());
        $this->assertTrue($learners->every(fn (Learner $learner) => $learner->owner_id === $teacher->id && $learner->currentClass->school_class_id === $class->id));
        $this->assertSame(1, AuditLog::query()->where('action', 'learners.imported')->count());

        // The draft is gone once saved.
        $this->get(route('learners.import.review'))->assertRedirect(route('learners.import'));
    }

    public function test_surname_first_names_are_split_the_right_way_and_can_be_swapped(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->paste($class, '0457 Otieno Amani Achieng F', ['surname_first' => '1'])->assertOk();
        $this->get(route('learners.import.review'))->assertSee('value="Amani"', false)->assertSee('value="Otieno"', false);

        $this->post(route('learners.import.swap-names'))->assertRedirect(route('learners.import.review'));
        $rows = $this->reviewedRows();
        $this->assertSame(['Otieno', 'Amani', 'Achieng'], [$rows[0]['first_name'], $rows[0]['middle_name'], $rows[0]['last_name']]);
    }

    public function test_learners_already_on_the_list_are_skipped_never_overwritten(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->paste($class, '0457 Amani Otieno F')->assertOk();
        $this->confirm($this->reviewedRows())->assertOk();

        $this->paste($class, "0457 Someone Else M\n0458 Brian Kiprop M")->assertOk();
        $this->get(route('learners.import.review'))
            ->assertSee(__('learners.import.already_added', ['name' => 'Amani Otieno']))
            ->assertSee(trans_choice('learners.import.save', 1, ['count' => 1]));

        // Even if the skipped row is posted as ticked, it isn't saved over the existing learner.
        $this->confirm([
            ['admission_number' => '0457', 'first_name' => 'Someone', 'middle_name' => '', 'last_name' => 'Else', 'gender' => 'male', 'include' => '1'],
            ...$this->reviewedRows(),
        ])->assertOk();

        $this->assertSame(['Amani Otieno', 'Brian Kiprop'], $this->learners()->pluck('full_name')->all());
        $this->assertStringContainsString(trans_choice('learners.import.saved_skipped', 1, ['count' => 1]), session('success'));
    }

    public function test_problems_are_shown_on_their_row_and_stop_the_save(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->paste($class, "0457 Amani Otieno\n0457 Brian Kiprop M\nChebet\n")->assertOk();

        $this->get(route('learners.import.review'))->assertOk()
            ->assertSee(__('learners.import.need_gender'))
            ->assertSee(__('learners.import.same_as_row', ['row' => 1]))
            ->assertSee(__('learners.import.need_admission'))
            ->assertSee(__('learners.import.need_last_name'));

        $rows = $this->reviewedRows();
        $this->confirm($rows)->assertStatus(422)->assertJsonValidationErrors(['rows.0.gender', 'rows.1.admission_number', 'rows.2.admission_number', 'rows.2.last_name']);
        $this->assertSame(0, Learner::acrossSchools()->count());

        // Fix the first two, untick the third: two saved.
        $rows[0]['gender'] = 'female';
        $rows[1]['admission_number'] = '0458';
        unset($rows[2]['include']);
        $this->confirm($rows)->assertOk();
        $this->assertSame(['0457', '0458'], $this->learners()->pluck('admission_number')->all());
    }

    public function test_nothing_ticked_and_an_expired_draft_are_explained(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->confirm([])->assertStatus(422)->assertJsonValidationErrors('rows');

        $this->paste($class, '0457 Amani Otieno F')->assertOk();
        $rows = $this->reviewedRows();
        unset($rows[0]['include']);
        $this->confirm($rows)->assertStatus(422)->assertJsonValidationErrors('rows');

        $this->deleteJson(route('learners.import.cancel'))->assertOk();
        $this->get(route('learners.import.review'))->assertRedirect(route('learners.import'));
    }

    // --- Spreadsheets ------------------------------------------------------------------------

    public function test_a_school_spreadsheet_with_known_headers_goes_straight_to_review_keeping_leading_zeros(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $file = $this->xlsx([
            ['KAMUKUNJI JUNIOR SCHOOL', '', '', ''],
            ['GRADE 7 EAST CLASS LIST', '', '', ''],
            ['NO.', 'ADM NO.', 'NAME OF LEARNER', 'SEX'],
            [1, '0457', 'AMANI ACHIENG OTIENO', 'F'],
            [2, 1234, 'Brian Kiprop', 'M'],
            ['', '', '', ''],
            [3, '0459', 'Wanjiru Kamau', 'G'],
        ]);

        $this->upload($class, $file)->assertOk()->assertJson(['redirect' => route('learners.import.review')]);

        $this->get(route('learners.import.review'))->assertSee('class.xlsx');
        $this->confirm($this->reviewedRows())->assertOk();

        $learners = $this->learners();
        $this->assertSame(['0457', '1234', '0459'], $learners->pluck('admission_number')->all());
        $this->assertSame(['Amani Achieng Otieno', 'Brian Kiprop', 'Wanjiru Kamau'], $learners->pluck('full_name')->all());
        $this->assertSame(['female', 'male', 'female'], $learners->pluck('gender')->map->value->all());
    }

    public function test_a_class_of_45_loads_from_excel_in_one_review(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $rows = [['Adm No', 'Full Name', 'Gender']];
        foreach (range(1, 45) as $n) {
            $rows[] = [sprintf('%04d', $n), 'Learner Number'.$n.' Test', $n % 2 ? 'M' : 'F'];
        }

        $this->upload($class, $this->xlsx($rows))->assertOk()->assertJson(['redirect' => route('learners.import.review')]);
        $this->get(route('learners.import.review'))->assertSee(trans_choice('learners.import.save', 45, ['count' => 45]));
        $this->confirm($this->reviewedRows())->assertOk();

        $this->assertSame(45, Learner::acrossSchools()->count());
        $this->assertSame('0001', $this->learners()->first()->admission_number);
    }

    public function test_surname_and_other_names_columns_are_combined(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->upload($class, $this->csv("\u{FEFF}Adm;Surname;Other Names;Gender\n0457;OTIENO;Amani Achieng;Female\n"))->assertOk();
        $rows = $this->reviewedRows();

        $this->assertSame(['0457', 'Amani', 'Achieng', 'Otieno', 'female'], [$rows[0]['admission_number'], $rows[0]['first_name'], $rows[0]['middle_name'], $rows[0]['last_name'], $rows[0]['gender']]);
    }

    public function test_unrecognised_columns_are_chosen_by_the_teacher(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->upload($class, $this->csv("Nambari,Jina,Jinsia\n0457,Amani Otieno,F\n0458,Brian Kiprop,M\n"))
            ->assertOk()
            ->assertJson(['redirect' => route('learners.import.columns')]);

        // Until the columns are chosen, the other steps send the teacher back to that step.
        $this->get(route('learners.import.review'))->assertRedirect(route('learners.import'));
        $this->get(route('learners.import'))->assertRedirect(route('learners.import.columns'));
        $this->get(route('learners.import.columns'))->assertOk()->assertSee('A · Nambari (e.g. 0457)');

        $this->postJson(route('learners.import.columns.store'), ['gender' => 2, 'header' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors('admission_number');
        $this->postJson(route('learners.import.columns.store'), ['admission_number' => 0, 'header' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors('full_name');

        $this->postJson(route('learners.import.columns.store'), ['admission_number' => 0, 'full_name' => 1, 'gender' => 2, 'header' => '1'])
            ->assertOk()->assertJson(['redirect' => route('learners.import.review')]);

        $this->confirm($this->reviewedRows())->assertOk();
        $this->assertSame(['Amani Otieno', 'Brian Kiprop'], $this->learners()->pluck('full_name')->all());
    }

    public function test_a_list_without_a_header_row_is_guessed_and_confirmed(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->upload($class, $this->csv("0457,Amani Otieno,F\n0458,Brian Kiprop,M\n"))->assertOk()->assertJson(['redirect' => route('learners.import.columns')]);

        $detected = LearnerSheet::detect([1 => ['0457', 'Amani Otieno', 'F'], 2 => ['0458', 'Brian Kiprop', 'M']]);
        $this->assertSame(['admission_number' => 0, 'full_name' => 1, 'gender' => 2], array_filter($detected['mapping'], fn ($index) => $index !== null));
        $this->assertFalse($detected['confident']);

        $this->postJson(route('learners.import.columns.store'), $detected['mapping'])->assertOk();
        $this->confirm($this->reviewedRows())->assertOk();
        $this->assertSame(2, Learner::acrossSchools()->count(), 'Without "first row has titles", the first row is a learner.');
    }

    public function test_the_template_downloads_and_is_recognised_when_filled(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $response = $this->get(route('learners.import.template'))->assertOk()->assertDownload('teos-learners-template.xlsx');
        $header = SimpleXlsx::read($response->baseResponse->getFile()->getPathname())[1];

        $this->upload($class, $this->xlsx([$header, ['0457', 'Amani', '', 'Otieno', 'F']]))->assertOk()->assertJson(['redirect' => route('learners.import.review')]);
        $this->confirm($this->reviewedRows())->assertOk();
        $this->assertSame('Amani Otieno', $this->learners()->sole()->full_name);
    }

    public function test_bad_files_are_refused_with_a_clear_message(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->upload($class, UploadedFile::fake()->create('class.xls', 10))->assertStatus(422)->assertJsonValidationErrors(['file' => __('learners.import.wrong_type')]);
        $this->upload($class, $this->csv('not really a spreadsheet', 'class.xlsx'))->assertStatus(422)->assertJsonValidationErrors(['file' => __('learners.import.unreadable')]);
        $this->upload($class, $this->csv(''))->assertStatus(422)->assertJsonValidationErrors('file');

        $big = "Adm,Name,Sex\n".implode("\n", array_map(fn (int $n) => "{$n},Learner Number,M", range(1, LearnerSheet::MAX_ROWS + 20)));
        $this->upload($class, $this->csv($big))->assertStatus(422)->assertJsonValidationErrors(['file' => __('learners.import.too_many', ['max' => LearnerSheet::MAX_ROWS])]);
    }

    // --- Who can import where ----------------------------------------------------------------

    public function test_a_teacher_cannot_import_into_a_colleagues_class(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $colleaguesClass = $this->addClass();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->addClass(['stream' => 'West']);

        $this->paste($colleaguesClass, '0457 Amani Otieno F')->assertStatus(422)->assertJsonValidationErrors('class_id');
        $this->upload($colleaguesClass, $this->csv("Adm,Name,Sex\n0457,Amani Otieno,F\n"))->assertStatus(422)->assertJsonValidationErrors('class_id');
    }

    public function test_confirmed_teachers_of_a_claimed_school_cannot_import(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $class = $this->addClass();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));

        $this->get(route('learners.import'))->assertForbidden();
        $this->paste($class, '0457 Amani Otieno F')->assertForbidden();
        $this->confirm([['admission_number' => '1', 'include' => '1']])->assertStatus(422);
        $this->assertSame(0, Learner::acrossSchools()->count());
    }

    public function test_a_claimed_schools_admin_skips_numbers_used_anywhere_in_the_school(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $east = $this->addClass();
        $west = $this->addClass(['stream' => 'West']);

        $this->paste($east, '0457 Amani Otieno F')->assertOk();
        $this->confirm($this->reviewedRows())->assertOk();

        $this->paste($west, "0457 Amani Otieno F\n0458 Brian Kiprop M")->assertOk();
        $this->confirm($this->reviewedRows())->assertOk();

        $this->assertSame(['0457', '0458'], $this->learners()->pluck('admission_number')->all());
        $this->assertSame($east->id, $this->learners()->first()->currentClass->school_class_id);
    }

    public function test_the_school_and_owner_come_from_the_signed_in_teacher(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();
        $other = School::factory()->create();

        $this->paste($class, '0457 Amani Otieno F')->assertOk();
        $rows = $this->reviewedRows([0 => ['school_id' => (string) $other->id, 'owner_id' => '1']]);
        $this->postJson(route('learners.import.confirm'), ['rows' => $rows, 'class_id' => 999, 'school_id' => $other->id])->assertOk();

        $learner = $this->learners()->sole();
        $this->assertSame([$teacher->school_id, $teacher->id, $class->id], [$learner->school_id, $learner->owner_id, $learner->currentClass->school_class_id]);
    }
}
