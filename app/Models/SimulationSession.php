<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimulationSession extends Model
{
    protected $fillable = ['user_id', 'current_step', 'mistakes', 'order_found', 'status', 'stars'];

    protected function casts(): array
    {
        return [
            'current_step' => 'integer', 'mistakes' => 'integer',
            'order_found' => 'boolean', 'stars' => 'integer',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SimulationMessage::class);
    }
}
