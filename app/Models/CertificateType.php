<?php

namespace App\Models;

use App\Traits\HasDeletionGuards;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateType extends Model
{
    use HasDeletionGuards, HasFactory;

    public const NAMES = [
        'الثانوية العامة - علمي علوم',
        'الثانوية العامة - علمي رياضة',
        'الثانوية العامة - أدبي',
        'الثانوية الأزهرية - علمي',
        'الثانوية الأزهرية - أدبي',
        'الدبلوم الفني الصناعي',
        'الدبلوم الفني التجاري',
        'الدبلوم الفني الزراعي',
        'الشهادات المعادلة العربية',
        'الشهادات المعادلة الأجنبية (IGCSE)',
        'الشهادات المعادلة الأجنبية (American Diploma)',
        'STEM',
    ];

    protected $fillable = ['name', 'total_score'];

    protected $blockingRelations = ['departments', 'students'];

    public function requirements(): BelongsToMany
    {
        return $this->belongsToMany(SpecializationRequirement::class, 'certificate_type_requirement', 'certificate_type_id', 'specialization_requirement_id');
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'certificate_type_department');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
