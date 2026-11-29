<?php

namespace App\Livewire\Instructor\Auth;

use App\Models\Instructor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;

class Login extends Component
{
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

        $throttleKey = 'instructor-login:'.Str::lower($this->username).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            $this->dispatch('toast', message: "محاولات كثيرة، حاول مرة أخرى بعد {$minutes} دقيقة", type: 'warning');

            return;
        }

        if (! Auth::guard('instructor')->attempt(['username' => $this->username, 'password' => $this->password, 'is_active' => true], $this->remember)) {
            RateLimiter::hit($throttleKey, 300);
            $this->dispatch('toast', message: 'بيانات الدخول غير صحيحة أو الحساب غير مفعل', type: 'error');

            return;
        }

        RateLimiter::clear($throttleKey);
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
