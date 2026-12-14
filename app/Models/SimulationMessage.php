<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SimulationMessage extends Model
{
    protected $fillable = ['request_id', 'kind', 'input', 'result'];

    protected function casts(): array
    {
        return ['result' => 'array'];
    }
}
