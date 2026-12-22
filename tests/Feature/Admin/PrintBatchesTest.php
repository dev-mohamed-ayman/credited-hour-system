<?php

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Models\Grade;
use App\Models\Registration;
use App\Models\RegistrationCourse;
use App\Models\Student;
use App\Support\PrintBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = billingWorld();

    foreach (['student_cards_print.view', 'seat_numbers_print.view', 'certificates_print.view', 'results.sheets'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $this->admin = $this->world['admin'];
    $this->admin->givePermissionTo(['student_cards_print.view', 'seat_numbers_print.view', 'certificates_print.view', 'results.sheets']);

    foreach (range(2, 5) as $number) {
        seatCardStudent($this->world, "طالب رقم {$number}", sprintf('CS25000%d', $number));
    }

    $this->students = Student::query()->orderBy('username')->get();
});

dataset('bulk prints', [
    'student cards' => ['print.student.cards.print'],
    'seat numbers' => ['print.seat.numbers.print'],
    'graduation certificates' => ['print.certificates.print'],
]);

it('prints everything at once when the students fit in one batch', function (string $route) {
    $response = $this->actingAs($this->admin)->post(route($route), ['batch_size' => 10])->assertSuccessful();

    foreach ($this->students as $student) {
        $response->assertSee($student->name);
    }

    $response->assertDontSee('الباتشات');
})->with('bulk prints');

it('lists the batches when the students are more than one batch', function (string $route) {
    $this->actingAs($this->admin)
        ->post(route($route), ['batch_size' => 2, 'level_id' => $this->world['level']->id])
        ->assertSuccessful()
        ->assertSee('مقسمين على')
        ->assertSee('باتش 1')
        ->assertSee('باتش 3')
        ->assertDontSee('باتش 4')
        ->assertSee('الطلاب من 5 إلى 5')
        ->assertSee('name="level_id" value="'.$this->world['level']->id.'"', false)
        ->assertSee('name="batch_size" value="2"', false);
})->with('bulk prints');

it('prints only the students of the chosen batch', function (string $route) {
    $response = $this->actingAs($this->admin)
        ->post(route($route), ['batch_size' => 2, 'batch' => 2])
        ->assertSuccessful()
        ->assertSee($this->students[2]->name)
        ->assertSee($this->students[3]->name);

    foreach ([0, 1, 4] as $outside) {
        $response->assertDontSee($this->students[$outside]->name);
    }
})->with('bulk prints');

it('keeps chosen students across the batches', function () {
    $chosen = $this->students->take(3)->pluck('id')->all();

    $this->actingAs($this->admin)
        ->post(route('print.student.cards.print'), ['batch_size' => 2, 'student_ids' => $chosen])
        ->assertSee('باتش 2')
        ->assertSee('name="student_ids[0]" value="'.$chosen[0].'"', false)
        ->assertSee('name="student_ids[2]" value="'.$chosen[2].'"', false);

    $this->actingAs($this->admin)
        ->post(route('print.student.cards.print'), ['batch_size' => 2, 'batch' => 2, 'student_ids' => $chosen])
        ->assertSee($this->students[2]->name)
        ->assertDontSee($this->students[0]->name)
        ->assertDontSee($this->students[3]->name);
});

it('rejects a batch size out of range', function (mixed $size) {
    $this->actingAs($this->admin)
        ->post(route('print.student.cards.print'), ['batch_size' => $size])
        ->assertSessionHasErrors('batch_size');
})->with(['zero' => 0, 'negative' => -5, 'too large' => PrintBatch::MAX_SIZE + 1, 'not a number' => 'abc']);

it('uses the default batch size when none is given', function () {
    expect(PrintBatch::fromRequest(request())->size)->toBe(PrintBatch::DEFAULT_SIZE);
});

it('splits the grade sheets into batches', function () {
    foreach ($this->students as $student) {
        $registration = Registration::create([
            'student_id' => $student->id, 'year_id' => $this->world['year']->id,
            'semester' => Semester::FIRST->value, 'status' => RegistrationStatus::APPROVED,
        ]);
        RegistrationCourse::create(['registration_id' => $registration->id, 'course_id' => $this->world['courses'][0]->id, 'grade_id' => Grade::query()->where('is_pending_default', true)->value('id')]);
    }

    $this->actingAs($this->admin)
        ->post(route('results.grade-sheets.print'), ['year_id' => $this->world['year']->id, 'batch_size' => 2])
        ->assertSee('باتش 3')
        ->assertSee('name="year_id" value="'.$this->world['year']->id.'"', false);

    $this->actingAs($this->admin)
        ->post(route('results.grade-sheets.print'), ['year_id' => $this->world['year']->id, 'batch_size' => 2, 'batch' => 3])
        ->assertSuccessful()
        ->assertSee($this->students[4]->name)
        ->assertDontSee($this->students[0]->name);
});

it('shows the batch size field on every bulk print page', function (string $route) {
    $this->actingAs($this->admin)->get(route($route))->assertSuccessful()->assertSee('name="batch_size"', false);
})->with(['print.student.cards.index', 'print.seat.numbers.index', 'print.certificates.index', 'results.grade-sheets.index']);
