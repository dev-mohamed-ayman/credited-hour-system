<?php

use App\Enums\Student\StudentStatus;
use App\Enums\Student\StudyStatus;
use App\Livewire\Admin\Student\BulkUpdate;
use App\Models\Nationality;
use App\Models\Student;
use App\Models\StudentActivity;
use App\Models\User;
use App\Services\StudentBulkUpdateService;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionsSeeder::class);
    $this->world = billingWorld();
    $this->first = $this->world['student'];
    $this->first->update(['phone' => '01111111111', 'status' => StudentStatus::REGISTERED]);
    $this->second = Student::create([
        'name' => 'طالب ثاني',
        'certificate_type_id' => $this->first->certificate_type_id,
        'national_id' => '29901010101022',
        'username' => 'CS250002',
        'password' => bcrypt('password'),
        'plain_password' => 'password',
        'department_id' => $this->first->department_id,
        'level_id' => $this->first->level_id,
    ]);
    $this->admin = User::factory()->create();
    grantWithDerivedPermissions($this->admin, 'students.edit');
    $this->actingAs($this->admin);
});

/**
 * @param  list<list<mixed>>  $rows
 */
function bulkSheet(array $rows): UploadedFile
{
    $path = sys_get_temp_dir().'/'.Str::uuid().'.xlsx';
    $writer = new XlsxWriter;
    $writer->openToFile($path);

    foreach ($rows as $row) {
        $writer->addRow(Row::fromValues($row));
    }

    $writer->close();

    return UploadedFile::fake()->createWithContent('students.xlsx', file_get_contents($path));
}

/**
 * @return array<string, list<list<mixed>>> sheet name => rows
 */
function readWorkbook(string $path): array
{
    $reader = new XlsxReader;
    $reader->open($path);
    $sheets = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $sheets[$sheet->getName()][] = $row->toArray();
        }
    }

    $reader->close();

    return $sheets;
}

it('writes a template with the code column and only the chosen columns, without data', function () {
    Nationality::create(['name' => 'مصري']);
    $path = sys_get_temp_dir().'/'.Str::uuid().'.xlsx';

    app(StudentBulkUpdateService::class)->writeTemplate($path, ['status', 'phone', 'nationality_id']);

    $sheets = readWorkbook($path);

    expect($sheets['تعديل الطلاب'])->toBe([['كود الطالب', 'الجنسية', 'الهاتف', 'الحالة']])
        ->and($sheets['القيم المتاحة'][0])->toBe(['الجنسية', 'الحالة'])
        ->and(array_column($sheets['القيم المتاحة'], 0))->toContain('مصري')
        ->and(array_column($sheets['القيم المتاحة'], 1))->toContain('مقيد')->not->toContain('سحب ملف');
});

it('downloads the template from the page', function () {
    Livewire::test(BulkUpdate::class)
        ->set('columns', ['name'])
        ->call('downloadTemplate')
        ->assertFileDownloaded('شيت تعديل الطلاب.xlsx');

    Livewire::test(BulkUpdate::class)
        ->call('downloadTemplate')
        ->assertHasErrors('columns');
});

it('updates several students at once and leaves blank cells untouched', function () {
    $nationality = Nationality::create(['name' => 'مصري']);

    Livewire::test(BulkUpdate::class)
        ->set('sheet', bulkSheet([
            ['كود الطالب', 'الهاتف', 'حالة الدراسة', 'الجنسية', 'النوع'],
            ['CS250001', null, 'باقي', 'مصري', 'أنثى'],
            ['CS250002', 1001234567, 'مستجد', null, null],
            [null, null, null, null, null],
        ]))
        ->call('upload')
        ->assertHasNoErrors()
        ->assertSet('errorsList', [])
        ->assertSet('summary.changed', 2);

    expect($this->first->fresh())
        ->phone->toBe('01111111111')
        ->study_status->toBe(StudyStatus::REMAINING)
        ->nationality_id->toBe($nationality->id)
        ->gender->toBe('female')
        ->and($this->second->fresh())
        ->phone->toBe('01001234567')
        ->study_status->toBe(StudyStatus::FRESHMAN)
        ->and(StudentActivity::query()->where('causer_id', $this->admin->id)->where('source', 'screen:admin.student.bulk-update')->count())->toBe(2);
});

it('rejects the whole sheet and lists every error when any row is invalid', function () {
    Livewire::test(BulkUpdate::class)
        ->set('sheet', bulkSheet([
            ['كود الطالب', 'الاسم', 'الرقم القومي', 'الحالة'],
            ['CS250001', 'اسم جديد', null, null],
            ['CS250001', 'مكرر', null, null],
            ['CS999999', 'غير موجود', null, null],
            ['CS250002', null, '29901010101011', 'حالة غريبة'],
        ]))
        ->call('upload')
        ->assertSet('summary', null)
        ->assertSet('errorsList', fn (array $errors) => count($errors) === 4
            && str_contains($errors[0]['message'], 'مكرر في الشيت')
            && str_contains($errors[1]['message'], 'لا يوجد طالب')
            && $errors[3]['row'] === 5);

    expect($this->first->fresh()->name)->toBe('طالب تجريبي');
});

it('refuses statuses that have their own workflow and unknown columns', function () {
    $analysis = app(StudentBulkUpdateService::class)->analyze([
        ['كود الطالب', 'الحالة'],
        ['CS250001', 'سحب ملف'],
    ]);

    expect($analysis['errors'][0]['message'])->toContain('صفحة سحب الملفات')
        ->and(app(StudentBulkUpdateService::class)->analyze([['كود الطالب', 'رقم السكشن']])['errors'][0]['message'])
        ->toContain('غير معروف');
});

it('hashes passwords set from the sheet and keeps the plain copy', function () {
    $analysis = app(StudentBulkUpdateService::class)->analyze([['كود الطالب', 'كلمة المرور'], ['CS250001', 12345678.0]]);

    app(StudentBulkUpdateService::class)->apply($analysis['updates']);

    $student = $this->first->fresh();

    expect($student->plain_password)->toBe('12345678')
        ->and(Hash::check('12345678', $student->password))->toBeTrue();
});

it('requires the edit permission', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('students.bulk-update'))
        ->assertForbidden();
});
