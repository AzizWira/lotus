<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $fillable = [
        'source_type',
        'source_id',
        'reference',
        'item_details',
        'description_type',
        'info',
        'qty',
        'country_id',
        'tracking_number',
        'status',
        'visible_publicly',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'visible_publicly' => 'boolean',
        ];
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function isBatchTracking(): bool
    {
        return $this->source_type === 'batch' && $this->source_id !== null;
    }

    public function statusHistories()
    {
        return $this->hasMany(StatusHistory::class, 'entity_id')->where('entity_type', 'shipment')
            ->orderBy('changed_at')->orderBy('id');
    }

    public function recordStatusChange(?string $previous, int $actor): void
    {
        $this->statusHistories()->create([
            'entity_type' => 'shipment',
            'from_status' => $previous,
            'to_status' => $this->status,
            'changed_at' => now(),
            'changed_by' => $actor,
        ]);
    }
}
