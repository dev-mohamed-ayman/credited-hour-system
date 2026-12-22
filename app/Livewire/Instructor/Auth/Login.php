<?php

namespace App\Livewire\Instructor\Auth;

use App\Livewire\Concerns\ThrottlesLoginAttempts;
use App\Models\Instructor;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class Login extends Component
{
    use ThrottlesLoginAttempts;

    public string $username = '';

    public string $password = '';

    public bool $remember = false;

    protected function rules(): array
    {
        return [
            'username' => 'required|string',
            'password' => 'required|string',
        ];
    }

    protected function messages(): array
    {
        return [
            'username.required' => 'اسم المستخدم مطلوب',
            'password.required' => 'كلمة المرور مطلوبة',
        ];
    }

    public function login(): void
    {
        $this->validate();

        if ($this->loginIsThrottled('instructor', $this->username, 'username')) {
            return;
        }

        if (! Auth::guard('instructor')->attempt(['username' => $this->username, 'password' => $this->password, 'is_active' => true], $this->remember)) {
            $this->recordFailedLogin('instructor', $this->username);
            $this->dispatch('toast', message: 'بيانات الدخول غير صحيحة أو الحساب غير مفعل', type: 'error');

            return;
        }

        $this->clearFailedLogins('instructor', $this->username);
        session()->regenerate();

        /** @var Instructor $instructor */
        $instructor = Auth::guard('instructor')->user();
        $instructor->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->redirect(session()->pull('url.intended', route('instructor.home')), navigate: false);
    }

    public function render(): View
    {
        return view('livewire.instructor.auth.login')
            ->extends('auth.layout')
            ->section('content');
    }
}
