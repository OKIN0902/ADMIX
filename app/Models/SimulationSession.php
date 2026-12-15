<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimulationSession extends Model
{
    protected $fillable = ['user_id', 'current_step', 'mistakes', 'order_found', 'status', 'stars', 'case_code', 'case_snapshot', 'start_request_id', 'retry_of'];

    protected function casts(): array
    {
        return [
            'current_step' => 'integer', 'mistakes' => 'integer',
            'order_found' => 'boolean', 'stars' => 'integer', 'case_snapshot' => 'array', 'retry_of' => 'integer',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SimulationMessage::class);
    }
}
