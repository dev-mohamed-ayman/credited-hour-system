<?php

namespace App\Models;

use App\Traits\HasDeletionGuards;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasDeletionGuards;

    protected $fillable = ['specialization_id', 'name'];

    protected $blockingRelations = ['students', 'certificateTypes', 'levels'];

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(Level::class, 'department_level');
    }

    public function certificateTypes(): BelongsToMany
    {
        return $this->belongsToMany(CertificateType::class, 'certificate_type_department');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
