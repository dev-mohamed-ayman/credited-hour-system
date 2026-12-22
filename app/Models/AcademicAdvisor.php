<?php

namespace App\Models;

use App\Traits\HasDeletionGuards;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class AcademicAdvisor extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\AcademicAdvisorFactory> */
    use HasDeletionGuards, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'username', 'password', 'max_students', 'current_students', 'is_active'];

    /**
     * Same defaults as the table, so a freshly created advisor is active in memory too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected $blockingRelations = ['students', 'assignments'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected $hidden = [
        'password',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(AcademicAdvisorAssignment::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
