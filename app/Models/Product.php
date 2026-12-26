<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public const TYPE_OPTIONS = [
        'po' => 'Pre-order (PO)',
        'ready_cn' => 'Ready Stock CN',
        'ready_ina' => 'Ready Stock INA',
    ];

    public const STOCK_LOCATIONS = ['ready_cn' => 'CN', 'ready_ina' => 'INA'];

    protected $fillable = [
        'country_id',
        'type',
        'name',
        'slug',
        'description',
        'image_path',
        'active',
        'payment_scheme',
        'item_fee_idr',
        'estimated_tax_idr',
        'free_shipping',
        'ems_tax',
        'tax_status',
        'apply_fansign',
        'location_note',
        'event_date', 'lotus_event_id', 'fandom', 'merch_type', 'ready_location', 'benefit_required',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'payment_scheme' => 'array',
            'item_fee_idr' => 'integer',
            'estimated_tax_idr' => 'integer',
            'free_shipping' => 'boolean',
            'ems_tax' => 'boolean',
            'apply_fansign' => 'boolean',
            'event_date' => 'date',
        ];
    }

    public function typeOption(): string
    {
        if ($this->type !== 'ready') {
            return 'po';
        }

        return array_search($this->ready_location, self::STOCK_LOCATIONS, true) ?: 'ready';
    }

    public function typeLabel(): string
    {
        return self::TYPE_OPTIONS[$this->typeOption()] ?? 'Ready Stock';
    }

    public function taxLabel(): string
    {
        $status = $this->tax_status ?: ($this->ems_tax ? 'included_estimate' : 'excluded');

        return $status === 'included_estimate'
            ? 'Sudah termasuk estimasi tax'
            : 'Belum termasuk tax';
    }

    public function lotusEvent()
    {
        return $this->belongsTo(LotusEvent::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function preorder()
    {
        return $this->hasOne(Preorder::class);
    }
}
