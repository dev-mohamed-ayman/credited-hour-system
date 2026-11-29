<?php

use App\Enums\MaterialDownloadPolicy;
use App\Enums\RegistrationStatus;
use App\Livewire\Instructor\Course\Materials;
use App\Models\CourseMaterial;
use App\Models\CourseMaterialView;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->world = platformWorld();
});

it('lets the instructor upload real PDFs only', function () {
    $pdf = UploadedFile::fake()->createWithContent('lecture-1.pdf', "%PDF-1.4\n%%EOF");
    $fake = UploadedFile::fake()->createWithContent('virus.pdf', 'MZ not a pdf');

    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(Materials::class, ['course' => $this->world['course']->id])
        ->set('uploads', [$pdf])
        ->set('uploadSection', 'الأسبوع الأول')
        ->call('save')
        ->assertHasNoErrors();

    $material = CourseMaterial::firstOrFail();
    expect($material->title)->toBe('lecture 1')
        ->and($material->section_title)->toBe('الأسبوع الأول')
        ->and($material->is_published)->toBeTrue();
    Storage::disk('local')->assertExists($material->file_path);

    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(Materials::class, ['course' => $this->world['course']->id])
        ->set('uploads', [$fake])
        ->call('save')
        ->assertHasErrors('uploads.0');

    expect(CourseMaterial::count())->toBe(1);
});

it('blocks instructors from courses they do not teach', function () {
    $other = $this->world['courses']->last();

    $this->actingAs($this->world['instructor'], 'instructor')
        ->get(route('instructor.courses.materials', $other))
        ->assertRedirect(route('instructor.home'));
});

it('shows published materials to approved students with a protected viewer', function () {
    $material = platformMaterial($this->world, ['title' => 'المحاضرة الأولى']);
    platformMaterial($this->world, ['title' => 'ملف مخفي', 'is_published' => false]);

    $this->actingAs($this->world['student'], 'student')
        ->get(route('student.courses.show', $this->world['course']->id))
        ->assertSuccessful()
        ->assertSee('المحاضرة الأولى')
        ->assertDontSee('ملف مخفي')
        ->assertDontSee(route('student.materials.download', $material->id));

    $this->get(route('student.materials.show', $material->id))
        ->assertSuccessful()
        ->assertSee('X-Platform-Viewer')
        ->assertSee($this->world['student']->username)
        ->assertDontSee($material->file_path);

    expect(CourseMaterialView::where('student_id', $this->world['student']->id)->value('views_count'))->toBe(1);
});

it('streams the file only to the in-page viewer through a valid signed link', function () {
    $material = platformMaterial($this->world);
    $signed = URL::temporarySignedRoute('student.materials.stream', now()->addMinutes(5), ['material' => $material->id]);
    $this->actingAs($this->world['student'], 'student');

    $this->get($signed)->assertForbidden();
    $this->get($signed, ['X-Platform-Viewer' => '1', 'Sec-Fetch-Dest' => 'document'])->assertForbidden();
    $this->get(route('student.materials.stream', $material->id), ['X-Platform-Viewer' => '1'])->assertForbidden();

    $response = $this->get($signed, ['X-Platform-Viewer' => '1'])->assertSuccessful();
    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline');
});

it('respects the admin download policy', function () {
    $material = platformMaterial($this->world);
    $this->actingAs($this->world['student'], 'student');

    $this->get(route('student.materials.download', $material->id))->assertRedirect(route('student.materials.show', $material->id));

    $this->world['course']->update(['allow_material_downloads' => true]);
    $this->get(route('student.materials.download', $material->id))->assertSuccessful()->assertDownload();

    $material->update(['download_policy' => MaterialDownloadPolicy::DENY]);
    $this->get(route('student.materials.download', $material->id))->assertRedirect();
});

it('hides materials from students without an approved registration', function (RegistrationStatus $status) {
    $material = platformMaterial($this->world);
    $student = Student::factory()->create();
    platformRegister($student, $this->world['year'], [$this->world['course']], $status);

    $this->actingAs($student, 'student')
        ->get(route('student.materials.show', $material->id))
        ->assertRedirect(route('student.courses.index'));

    $this->get(URL::temporarySignedRoute('student.materials.stream', now()->addMinutes(5), ['material' => $material->id]), ['X-Platform-Viewer' => '1'])->assertNotFound();
})->with([RegistrationStatus::PENDING, RegistrationStatus::REJECTED]);

it('keeps past-term materials available in the archive', function () {
    $material = platformMaterial($this->world, ['title' => 'ملف الترم الأول']);
    $this->world['year']->update(['first_semester_status' => \App\Enums\SemesterStatus::DISABLED, 'second_semester_status' => \App\Enums\SemesterStatus::OPEN_REGISTRATION]);

    $this->actingAs($this->world['student'], 'student')
        ->get(route('student.courses.show', [$this->world['course']->id, 'term' => $this->world['year']->id.':first']))
        ->assertSuccessful()
        ->assertSee('ملف الترم الأول')
        ->assertSee('أرشيف');

    $this->get(route('student.materials.show', $material->id))->assertSuccessful();
});
