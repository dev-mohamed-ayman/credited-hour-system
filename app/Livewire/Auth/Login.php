<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ThrottlesLoginAttempts;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Login extends Component
{
    use ThrottlesLoginAttempts;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    protected function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|min:6',
        ];
    }

    protected function messages(): array
    {
        return [
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.email' => 'يرجى إدخال بريد إلكتروني صالح',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل',
        ];
    }

    public function login(): void
    {
        $this->validate();

        if ($this->loginIsThrottled('admin', $this->email, 'email')) {
            return;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->recordFailedLogin('admin', $this->email);
            $this->dispatch('toast', ['message' => 'بيانات الدخول غير صحيحة', 'type' => 'error']);

            return;
        }

        $this->clearFailedLogins('admin', $this->email);
        session()->regenerate();

        $intended = session()->pull('url.intended');

        if (! $intended || $intended === route('dashboard')) {
            $intended = Auth::user()->homeUrl();
        }

        $this->redirect($intended, navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->extends('auth.layout')
            ->section('content');
    }
}
