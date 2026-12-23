<?php

use App\Livewire\Admin\Student\Create;
use App\Models\AcademicAdvisorAssignment;
use App\Models\CertificateType;
use App\Models\City;
use App\Models\Country;
use App\Models\Nationality;
use App\Models\Student;
use App\Models\User;
use App\Rules\EgyptianNationalId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = billingWorld();
    $this->certificateType = CertificateType::query()->firstOrFail();

    AcademicAdvisorAssignment::create([
        'academic_advisor_id' => $this->world['advisor']->id,
        'specialization_id' => $this->world['specialization']->id,
    ]);

    Permission::firstOrCreate(['name' => 'students.create', 'guard_name' => 'web']);
    $this->actingAs(User::factory()->create()->givePermissionTo('students.create'));
});

/**
 * The create form with every quick-form field filled with valid values.
 */
function quickStudentForm(array $overrides = []): \Livewire\Features\SupportTesting\Testable
{
    $world = test()->world;

    $component = Livewire::test(Create::class)
        ->set('name', 'أحمد محمد علي')
        ->set('national_id', '30501011234577')
        ->set('specialization_id', $world['specialization']->id)
        ->set('department_id', $world['department']->id)
        ->set('level_id', $world['level']->id)
        ->set('certificate_type_id', test()->certificateType->id)
        ->set('score', 300);

    foreach ($overrides as $property => $value) {
        $component->set($property, $value);
    }

    return $component;
}

/**
 * The create form with the full form open and every field filled with valid values.
 */
function fullStudentForm(array $overrides = []): \Livewire\Features\SupportTesting\Testable
{
    Storage::fake('public');
    $country = Country::create(['name' => 'مصر']);
    $city = City::create(['name' => 'القاهرة', 'country_id' => $country->id]);
    $nationality = Nationality::create(['name' => 'مصري']);

    return quickStudentForm(array_merge([
        'showFullForm' => true,
        'religion' => 'مسلم',
        'image' => UploadedFile::fake()->image('student.jpg'),
        'nationality_id' => $nationality->id,
        'country_id' => $country->id,
        'city_id' => $city->id,
        'address' => 'شارع التحرير، القاهرة',
        'national_id_place' => 'سجل مدني القاهرة',
        'graduation_date' => '2023-07-01',
        'seat_number' => '123456',
        'phone' => '01012345678',
    ], $overrides));
}

test('the quick form saves a student with only the basic fields', function () {
    quickStudentForm()->call('save')->assertHasNoErrors()->assertRedirect(route('students.index'));

    $student = Student::query()->where('national_id', '30501011234577')->firstOrFail();

    expect($student->religion)->toBeNull()
        ->and($student->phone)->toBeNull()
        ->and($student->gender)->toBe('male')
        ->and((string) $student->birth_date)->toBe('2005-01-01');
});

test('the quick form does not require the full form fields', function () {
    quickStudentForm()->call('save')
        ->assertHasNoErrors(['religion', 'image', 'phone', 'birth_date', 'address', 'seat_number']);
});

test('the full form saves a student with every field', function () {
    fullStudentForm()->call('save')->assertHasNoErrors()->assertRedirect(route('students.index'));

    $student = Student::query()->where('national_id', '30501011234577')->firstOrFail();

    expect($student->religion)->toBe('مسلم')
        ->and($student->phone)->toBe('01012345678')
        ->and($student->image)->not->toBeNull();
});

test('religion has no default and must be chosen in the full form', function () {
    expect(Livewire::test(Create::class)->get('religion'))->toBe('');

    fullStudentForm(['religion' => ''])->call('save')->assertHasErrors(['religion' => 'required']);
});

test('the full form requires the image and the student phone but not the guardian phone', function () {
    fullStudentForm(['image' => null, 'phone' => '', 'guardian_phone_1' => ''])
        ->call('save')
        ->assertHasErrors(['image' => 'required', 'phone' => 'required'])
        ->assertHasNoErrors('guardian_phone_1');
});

test('phones must be valid egyptian mobile numbers for local students', function (string $phone) {
    fullStudentForm(['phone' => $phone])->call('save')->assertHasErrors('phone');
})->with(['too short' => '0101234567', 'too long' => '010123456789', 'wrong prefix' => '01312345678', 'letters' => '0101234abcd']);

test('arabic digits in phones are converted', function () {
    fullStudentForm(['phone' => '٠١٠١٢٣٤٥٦٧٨'])->assertSet('phone', '01012345678')->assertHasNoErrors('phone');
});

test('foreign students may use international phone numbers', function () {
    fullStudentForm(['is_foreign' => true, 'phone' => '+966512345678'])->call('save')->assertHasNoErrors('phone');
});

test('the national id must be a valid egyptian national id', function (string $nationalId) {
    quickStudentForm(['national_id' => $nationalId])->call('save')->assertHasErrors('national_id');
})->with([
    'one digit' => '1',
    'thirteen digits' => '3050101123457',
    'fifteen digits' => '305010112345777',
    'twenty digits' => '30501011234577123456',
    'letters' => '3050101123457A',
    'wrong century' => '40501011234577',
    'impossible date' => '30513451234577',
    'future birth date' => '39901011234577',
    'unknown governorate' => '30501019934577',
]);

test('the national id must be unique', function () {
    quickStudentForm(['national_id' => '29901010101011'])->call('save')->assertHasErrors(['national_id' => 'unique']);
});

test('the passport number must be 6 to 9 letters and digits', function (string $passport, bool $valid) {
    $component = quickStudentForm(['identity_type' => 'passport', 'national_id' => $passport])->call('save');

    $valid ? $component->assertHasNoErrors('national_id') : $component->assertHasErrors('national_id');
})->with([
    'egyptian passport' => ['A12345678', true],
    'lower case is upper cased' => ['a1234567', true],
    'too short' => ['A1234', false],
    'too long' => ['A123456789', false],
    'symbols' => ['A12-34#5', false],
    'a single repeated character' => ['11111111', false],
]);

test('switching to a passport validates the number as a passport', function () {
    quickStudentForm(['national_id' => 'A12345678'])
        ->assertHasErrors('national_id')
        ->set('identity_type', 'passport')
        ->assertHasNoErrors('national_id');
});

test('the score must be between half the certificate total and the total', function (float $score, bool $valid) {
    $component = quickStudentForm(['score' => $score])->call('save');

    $valid ? $component->assertHasNoErrors('score') : $component->assertHasErrors('score');
})->with([
    'zero' => [0, false],
    'twenty' => [20, false],
    'just below half' => [204.99, false],
    'exactly half' => [205, true],
    'full marks' => [410, true],
    'above the total' => [410.5, false],
]);

test('a score above 100 percent is rejected for a certificate out of 100', function () {
    $certificate = CertificateType::create(['name' => 'دبلوم', 'total_score' => 100]);

    quickStudentForm(['certificate_type_id' => $certificate->id, 'score' => 101])->call('save')->assertHasErrors(['score' => 'max']);
    quickStudentForm(['certificate_type_id' => $certificate->id, 'score' => 49])->call('save')->assertHasErrors(['score' => 'min']);
});

test('the name must be at least three names of letters', function (string $name) {
    quickStudentForm(['name' => $name])->call('save')->assertHasErrors('name');
})->with(['one name' => 'أحمد', 'two names' => 'أحمد محمد', 'digits' => 'أحمد محمد 123']);

test('the full form checks dates and the seat number', function () {
    fullStudentForm([
        'birth_date' => now()->subYears(5)->toDateString(),
        'graduation_date' => now()->addYear()->toDateString(),
        'seat_number' => '12 34#',
    ])->call('save')->assertHasErrors(['birth_date', 'graduation_date', 'seat_number']);
});

test('the national id encodes the birth date and gender', function () {
    expect(EgyptianNationalId::birthDate('29901010101011')?->toDateString())->toBe('1999-01-01')
        ->and(EgyptianNationalId::gender('29901010101011'))->toBe('male')
        ->and(EgyptianNationalId::gender('30501011234567'))->toBe('female');
});
