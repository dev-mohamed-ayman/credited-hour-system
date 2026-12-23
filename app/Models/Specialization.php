<?php

namespace App\Models;

use App\Traits\HasDeletionGuards;
use Illuminate\Database\Eloquent\Model;

class Specialization extends Model
{
    use HasDeletionGuards;

    protected $fillable = ['name', 'code', 'course_code'];

    protected $blockingRelations = ['departments', 'requirements'];

    public function requirements()
    {
        return $this->hasMany(SpecializationRequirement::class);
    }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }
}
