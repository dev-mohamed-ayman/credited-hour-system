<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecializationRequirement extends Model
{
    protected $fillable = ['specialization_id', 'subject_name', 'min_score'];

    public function specialization()
    {
        return $this->belongsTo(Specialization::class);
    }

    public function certificateTypes()
    {
        return $this->belongsToMany(CertificateType::class, 'certificate_type_requirement', 'specialization_requirement_id', 'certificate_type_id');
    }
}
