<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'customer_id',
        'order_id',
        'import_run_id',
        'invoice_number',
        'type',
        'amount',
        'paid_amount',
        'penalty_amount',
        'deadline_at',
        'overdue_notified_at',
        'status',
        'notes', 'payment_stage', 'proof_retry_until', 'penalty_frozen_at', 'package_size', 'shopee_url',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_amount' => 'integer',
            'penalty_amount' => 'integer',
            'deadline_at' => 'datetime',
            'overdue_notified_at' => 'datetime', 'payment_stage' => 'integer', 'proof_retry_until' => 'datetime', 'penalty_frozen_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function groupedOrders()
    {
        return $this->belongsToMany(Order::class, 'lotus_invoice_orders');
    }

    public function relatedOrders()
    {
        $orders = $this->groupedOrders;
        return $this->order ? $orders->push($this->order)->unique('id') : $orders;
    }

    public function importRun()
    {
        return $this->belongsTo(ImportRun::class);
    }

    public function payments()
    {
        return $this->belongsToMany(Payment::class, 'invoice_payment')
            ->withPivot('allocated_amount')
            ->withTimestamps();
    }

    public function adjustment()
    {
        return $this->hasOne(OrderAdjustment::class);
    }

    public function recalculatePenalty(): int
    {
        if ($this->payment_stage !== 2 || !$this->deadline_at || now()->lte($this->deadline_at)
            || $this->penalty_frozen_at || !in_array($this->status, ['unpaid', 'partial', 'overdue'], true)) {
            return $this->penalty_amount;
        }

        $days = $this->deadline_at->copy()->startOfDay()->diffInDays(now()->startOfDay());
        $amount = min(15000, max(0, (int) $days) * 1000);
        if ($amount !== $this->penalty_amount) {
            // A page read must not overwrite an amount frozen by a concurrent upload.
            self::whereKey($this->id)->whereNull('penalty_frozen_at')
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->update(['penalty_amount' => $amount]);
            $this->refresh();
        }

        return $this->penalty_amount;
    }

    public function outstanding(): int
    {
        return $this->status === 'cancelled' ? 0 : max(0, ($this->amount + $this->penalty_amount) - $this->paid_amount);
    }
}
