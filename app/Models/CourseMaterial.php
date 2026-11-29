<?php

namespace App\Models;

use App\Enums\MaterialDownloadPolicy;
use App\Enums\Semester;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseMaterial extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Private disk the PDFs live on; never served from a public URL.
     */
    public const DISK = 'local';

    protected $fillable = [
        'course_id', 'year_id', 'semester', 'instructor_id', 'title', 'description', 'section_title',
        'sort_order', 'file_path', 'original_name', 'size', 'download_policy', 'is_published', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'semester' => Semester::class,
            'download_policy' => MaterialDownloadPolicy::class,
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'size' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(Year::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(CourseMaterialView::class);
    }

    /**
     * Whether students may download the file, combining the admin's per-file
     * override with the course-wide setting.
     */
    public function isDownloadable(): bool
    {
        return match ($this->download_policy) {
            MaterialDownloadPolicy::ALLOW => true,
            MaterialDownloadPolicy::DENY => false,
            default => (bool) $this->course?->allow_material_downloads,
        };
    }

    public function humanSize(): string
    {
        $size = (int) $this->size;

        return match (true) {
            $size >= 1048576 => number_format($size / 1048576, 1).' MB',
            $size >= 1024 => number_format($size / 1024).' KB',
            default => $size.' B',
        };
    }
}
