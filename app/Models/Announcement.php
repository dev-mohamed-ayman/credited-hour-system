<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A message an instructor (to a course) or the administration (to a filtered audience) sent to students.
 */
class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'sender_type', 'sender_id', 'course_id', 'year_id', 'semester', 'audience', 'audience_label',
        'title', 'body', 'url', 'recipients_count',
    ];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'recipients_count' => 'integer',
        ];
    }

    public function sender(): MorphTo
    {
        return $this->morphTo();
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function senderName(): string
    {
        return match (true) {
            $this->sender instanceof Instructor => $this->sender->displayName(),
            $this->sender instanceof User => $this->sender->name,
            default => '—',
        };
    }
}
