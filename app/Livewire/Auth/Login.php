<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ThrottlesLoginAttempts;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;

/**
 * The one staff login page. Nobody picks a role: an email signs in an admin (users table),
 * anything else is a username tried against the advisors, then the instructors.
 */
class Login extends Component
{
    use ThrottlesLoginAttempts;

    public string $identifier = '';

    public string $password = '';

    public bool $remember = false;

    protected function rules(): array
    {
        return [
            'identifier' => 'required|string|max:255',
            'password' => 'required|string',
        ];
    }

    protected function messages(): array
    {
        return [
            'identifier.required' => 'البريد الإلكتروني أو اسم المستخدم مطلوب',
            'password.required' => 'كلمة المرور مطلوبة',
        ];
    }

    public function login(): void
    {
        $this->validate();

        $identifier = trim($this->identifier);

        if ($this->loginIsThrottled('staff', $identifier, 'identifier')) {
            return;
        }

        $guard = $this->attemptStaffLogin($identifier);

        if ($guard === null) {
            $this->recordFailedLogin('staff', $identifier);
            $this->dispatch('toast', message: 'بيانات الدخول غير صحيحة أو الحساب غير مفعل', type: 'error');

            return;
        }

        $this->clearFailedLogins('staff', $identifier);
        session()->regenerate();

        $this->redirect($this->homeFor($guard), navigate: false);
    }

    /**
     * Signs the account in on its own guard and returns that guard, or null when nothing matched.
     */
    private function attemptStaffLogin(string $identifier): ?string
    {
        if (Str::contains($identifier, '@')) {
            return Auth::guard('web')->attempt(['email' => $identifier, 'password' => $this->password], $this->remember)
                ? 'web'
                : null;
        }

        foreach (['advisor', 'instructor'] as $guard) {
            if (Auth::guard($guard)->attempt(['username' => $identifier, 'password' => $this->password, 'is_active' => true], $this->remember)) {
                return $guard;
            }
        }

        return null;
    }

    /**
     * Where the account lands: the page it was sent away from when that page belongs to its own portal.
     */
    private function homeFor(string $guard): string
    {
        $intended = session()->pull('url.intended');

        if ($guard === 'instructor') {
            /** @var Instructor $instructor */
            $instructor = Auth::guard('instructor')->user();
            $instructor->forceFill(['last_login_at' => now()])->saveQuietly();
        }

        [$portal, $home] = match ($guard) {
            'advisor' => [url('/advisor'), route('advisor.dashboard')],
            'instructor' => [url('/instructor'), route('instructor.home')],
            default => [url('/admin'), null],
        };

        if (is_string($intended) && Str::startsWith($intended, $portal) && $intended !== route('dashboard')) {
            return $intended;
        }

        if ($home !== null) {
            return $home;
        }

        /** @var User $user */
        $user = Auth::guard('web')->user();

        return $user->homeUrl();
    }

    public function render(): View
    {
        return view('livewire.auth.login')
            ->extends('auth.layout')
            ->section('content');
    }
}
