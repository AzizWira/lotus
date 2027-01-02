<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CustomerMerge extends Model
{
    use HasUuids;

    protected $fillable = ['source_id', 'target_id', 'target_email', 'requested_by', 'status', 'run_at'];

    protected function casts(): array
    {
        return ['source_id' => 'integer', 'target_id' => 'integer', 'requested_by' => 'integer', 'run_at' => 'datetime'];
    }
}
