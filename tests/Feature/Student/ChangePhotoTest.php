<?php

use App\Livewire\Student\ChangePhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->world = billingWorld();
    $this->student = $this->world['student'];
});

it('blocks students whose level does not allow changing the photo', function () {
    $this->actingAs($this->student, 'student')
        ->get(route('student.change-photo'))
        ->assertForbidden();

    $this->actingAs($this->student, 'student')
        ->get(route('student.dashboard'))
        ->assertDontSee('تغيير الصورة الشخصية');
});

it('lets students of an allowed level upload a new photo', function () {
    $this->world['level']->update(['students_can_change_photo' => true]);
    Storage::disk('public')->put('students/old.jpg', 'old');
    $this->student->forceFill(['image' => 'students/old.jpg'])->saveQuietly();

    $this->actingAs($this->student->fresh(), 'student')
        ->get(route('student.dashboard'))
        ->assertSee('تغيير الصورة الشخصية');

    Livewire::actingAs($this->student->fresh(), 'student')
        ->test(ChangePhoto::class)
        ->set('photo', UploadedFile::fake()->image('me.jpg'))
        ->call('save')
        ->assertHasNoErrors();

    $image = $this->student->fresh()->image;
    expect($image)->toStartWith('students/')->not->toBe('students/old.jpg');
    Storage::disk('public')->assertExists($image);
    Storage::disk('public')->assertMissing('students/old.jpg');
});

it('rejects files that are not images', function () {
    $this->world['level']->update(['students_can_change_photo' => true]);

    Livewire::actingAs($this->student->fresh(), 'student')
        ->test(ChangePhoto::class)
        ->set('photo', UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'))
        ->call('save')
        ->assertHasErrors(['photo']);
});

it('lets an admin toggle the photo permission on a level', function () {
    foreach (['levels.view', 'levels.edit'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $admin = User::factory()->create();
    $admin->givePermissionTo(['levels.view', 'levels.edit']);
    $level = $this->world['level'];

    $this->actingAs($admin)
        ->put(route('levels.update', $level), ['name' => $level->name, 'students_can_change_photo' => 'on'])
        ->assertRedirect(route('levels.index'));
    expect($level->fresh()->students_can_change_photo)->toBeTrue();

    $this->actingAs($admin)
        ->put(route('levels.update', $level), ['name' => $level->name])
        ->assertRedirect(route('levels.index'));
    expect($level->fresh()->students_can_change_photo)->toBeFalse();
});
