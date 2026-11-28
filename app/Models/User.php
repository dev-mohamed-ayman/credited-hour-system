<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\HasDeletionGuards;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasDeletionGuards, HasFactory, HasRoles, Notifiable;

    protected array $blockingRelations = [];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_super_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    /**
     * The page a user lands on after login. Accounts limited to chairman reports
     * (no dashboard access) go straight to their reports.
     */
    public function homeUrl(): string
    {
        if ($this->can('dashboard.view')) {
            return route('dashboard');
        }

        if ($this->canAny(['chairman_reports.students_stats', 'chairman_reports.registration_stats', 'chairman_reports.fees_stats'])) {
            return route('chairman.semester-stats');
        }

        if ($this->can('chairman_reports.finance_report')) {
            return route('chairman.finance-report');
        }

        if ($this->canAny(\App\Livewire\Admin\Reports\Index::hubPermissions())) {
            return route('reports.index');
        }

        return route('dashboard');
    }
}
