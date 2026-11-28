<?php

namespace App\Models;

use App\Enums\Student\EnlistmentStatus;
use App\Traits\LogsStudentActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Military conscription (التجنيد) record of a male Egyptian student.
 */
class StudentEnlistment extends Model
{
    /** @use HasFactory<\Database\Factories\StudentEnlistmentFactory> */
    use HasFactory;

    use LogsStudentActivity;

    protected $fillable = [
        'student_id',
        'status',
        'military_number_year',
        'military_number_center',
        'military_number_serial',
        'recruitment_area',
        'decision_number',
        'decision_date',
        'exemption_expiry_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnlistmentStatus::class,
            'decision_date' => 'date:Y-m-d',
            'exemption_expiry_date' => 'date:Y-m-d',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
