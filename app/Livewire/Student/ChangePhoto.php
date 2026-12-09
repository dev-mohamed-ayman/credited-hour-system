<?php

namespace App\Livewire\Student;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ChangePhoto extends Component
{
    use WithFileUploads;

    public ?TemporaryUploadedFile $photo = null;

    public function mount(): void
    {
        abort_unless(auth('student')->user()->canChangePhoto(), 403);
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'photo.required' => 'اختر صورة أولاً',
            'photo.image' => 'الملف المختار ليس صورة',
            'photo.mimes' => 'الصيغ المسموح بها: JPG أو PNG أو WEBP',
            'photo.max' => 'أقصى حجم للصورة 1 ميجابايت',
        ];
    }

    public function save(): void
    {
        $student = auth('student')->user();
        abort_unless($student->canChangePhoto(), 403);

        $this->validate();

        $previousImage = $student->image;
        $student->update(['image' => $this->photo->store('students', 'public')]);

        if ($previousImage && Storage::disk('public')->exists($previousImage)) {
            Storage::disk('public')->delete($previousImage);
        }

        $this->reset('photo');

        $this->dispatch('toast', message: 'تم تحديث الصورة الشخصية بنجاح', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.student.change-photo', [
            'student' => auth('student')->user(),
        ])
            ->extends('student.layouts.platform', ['title' => 'تغيير الصورة الشخصية'])
            ->section('content');
    }
}
