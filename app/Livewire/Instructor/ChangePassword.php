<?php

namespace App\Livewire\Instructor;

use App\Models\Instructor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class ChangePassword extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'current_password.required' => 'كلمة المرور الحالية مطلوبة',
            'password.required' => 'كلمة المرور الجديدة مطلوبة',
            'password.min' => 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق',
            'password.different' => 'يجب أن تختلف كلمة المرور الجديدة عن الحالية',
        ];
    }

    public function updatePassword(): void
    {
        $this->validate();

        /** @var Instructor $instructor */
        $instructor = auth('instructor')->user();

        if (! Hash::check($this->current_password, $instructor->password)) {
            $this->addError('current_password', 'كلمة المرور الحالية غير صحيحة');

            return;
        }

        $instructor->update(['password' => $this->password]);
        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->dispatch('toast', message: 'تم تغيير كلمة المرور بنجاح', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.instructor.change-password')
            ->extends('instructor.layouts.platform', ['title' => 'تغيير كلمة المرور'])
            ->section('content');
    }
}
