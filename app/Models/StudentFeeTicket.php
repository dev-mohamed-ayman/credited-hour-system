<?php

namespace App\Models;

use App\Enums\Semester;
use App\Traits\LogsStudentActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFeeTicket extends Model
{
    use LogsStudentActivity;

    protected $fillable = [
        'ticket_number',
        'student_id',
        'fee_type',
        'fee_id',
        'fee_name',
        'amount',
        'original_amount',
        'discount_amount',
        'status',
        'ministerial_receipt_number',
        'payment_method',
        'cash_amount',
        'credit_amount',
        'visa_last_four',
        'paid_at',
        'notes',
        'year_id',
        'semester',
        'specialization_id',
        'level_id',
        'department_id',
        'gender',
        'fee_details',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'semester' => Semester::class,
            'fee_details' => 'array',
            'amount' => 'decimal:2',
            'original_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'cash_amount' => 'decimal:2',
            'credit_amount' => 'decimal:2',
        ];
    }

    /**
     * The part paid in cash. Mixed payments made before the split was recorded count as card.
     */
    public function cashPortion(): float
    {
        if ($this->cash_amount !== null) {
            return (float) $this->cash_amount;
        }

        return ($this->payment_method ?: 'cash') === 'cash' ? (float) $this->amount : 0.0;
    }

    /**
     * The part paid by card (visa).
     */
    public function creditPortion(): float
    {
        if ($this->credit_amount !== null) {
            return (float) $this->credit_amount;
        }

        return (float) $this->amount - $this->cashPortion();
    }

    public function discountUsages(): HasMany
    {
        return $this->hasMany(StudentDiscountUsage::class, 'student_fee_ticket_id');
    }

    /**
     * The gross value before any discount: original snapshot when discounted, net otherwise.
     */
    public function grossAmount(): float
    {
        return (float) ($this->original_amount ?? $this->amount);
    }

    public function hasDiscount(): bool
    {
        return $this->original_amount !== null && (float) $this->discount_amount > 0;
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid' || $this->paid_at !== null;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function scopeUnpaid($query)
    {
        return $query->where('status', 'pending');
    }

    public function year()
    {
        return $this->belongsTo(Year::class);
    }

    public function specialization()
    {
        return $this->belongsTo(Specialization::class);
    }

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function fee()
    {
        if ($this->fee_type === 'additional') {
            return $this->belongsTo(AdditionalFee::class, 'fee_id');
        }

        return $this->belongsTo(RegistrationFee::class, 'fee_id');
    }
}
