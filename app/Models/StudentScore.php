<?php

namespace App\Models;

use App\Traits\LogsStudentActivity;
use Illuminate\Database\Eloquent\Model;

class StudentScore extends Model
{
    use LogsStudentActivity;

    protected $fillable = ['student_id', 'specialization_requirement_id', 'score'];

    public function requirement()
    {
        return $this->belongsTo(SpecializationRequirement::class, 'specialization_requirement_id');
    }
}
