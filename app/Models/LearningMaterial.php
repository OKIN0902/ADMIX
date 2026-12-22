<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LearningMaterial extends Model
{
    protected $fillable = [
        'created_by', 'title', 'stage', 'sort_order', 'description', 'content',
        'video_url', 'source_disk', 'source_path', 'source_filename', 'source_mime',
        'source_size', 'status', 'conversion_status', 'conversion_error',
        'slide_count', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'stage' => 'integer',
            'sort_order' => 'integer',
            'source_size' => 'integer',
            'slide_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function slides(): HasMany
    {
        return $this->hasMany(MaterialSlide::class)->orderBy('slide_number');
    }

    public function firstSlide(): HasOne
    {
        return $this->hasOne(MaterialSlide::class)->oldestOfMany('slide_number');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('conversion_status', 'ready');
    }
}
