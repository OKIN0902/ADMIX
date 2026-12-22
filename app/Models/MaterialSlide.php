<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialSlide extends Model
{
    protected $fillable = [
        'learning_material_id', 'slide_number', 'disk', 'path',
        'mime_type', 'file_size', 'width', 'height',
    ];

    protected function casts(): array
    {
        return [
            'slide_number' => 'integer',
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }
}
