<?php

namespace App\Services;

use App\Models\{Invoice, Order, OrderItem, StatusHistory};
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Support\Facades\DB;

class LotusOrders
{
    public function expire(string $group): void
    {
        DB::transaction(function () use ($group) {
            $invoices = Invoice::where('payment_stage', 1)
                ->whereHas('order', fn ($query) => $query->where('checkout_group', $group))
                ->where('status', '!=', 'cancelled')
                ->orderBy('id')->lockForUpdate()->get();

            if ($invoices->isEmpty() || $invoices->contains(fn (Invoice $invoice) =>
                $invoice->status !== 'unpaid' || !$invoice->deadline_at || now()->lt($invoice->deadline_at)
            ) || $invoices->contains(fn (Invoice $invoice) => $invoice->payments()->exists())) {
                return;
            }

            foreach ($invoices as $invoice) {
                $order = Order::whereKey($invoice->order_id)->lockForUpdate()->firstOrFail();
                foreach ($order->items()->lockForUpdate()->get() as $item) {
                    $this->cancelQuantity($order, $item, $item->qty - $item->cancelled_qty - $item->refunded_qty);
                }
                $invoice->update(['status' => 'cancelled']);
                $this->recordStatus($order, 'cancelled', 'Bukti payment 1 belum diunggah dalam dua jam.');
            }
        }, 3);
    }

    public function cancelQuantity(Order $order, OrderItem $item, int $quantity, bool $refund = false, ?string $note = null): void
    {
        if ($quantity <= 0) {
            return;
        }
        if ($order->source_type === 'ready' && !$refund) {
            $item->variant()->whereNotNull('stock')->increment('stock', $quantity);
        }
        $item->increment($refund ? 'refunded_qty' : 'cancelled_qty', $quantity);
        if ($note) {
            $item->update(['refund_note' => trim(($item->refund_note ? $item->refund_note."\n" : '').$note)]);
        }
    }

    public function recordStatus(Order $order, string $status, string $note, ?int $actor = null): void
    {
        $from = $order->status;
        $order->update(['status' => $status]);
        StatusHistory::create([
            'entity_type' => 'order', 'entity_id' => $order->id, 'from_status' => $from,
            'to_status' => $status, 'notes' => $note, 'changed_by' => $actor, 'changed_at' => now(),
        ]);
        if ($from !== $status && $order->customer) {
            DB::afterCommit(function () use ($order, $status) {
                try {
                    $order->customer->notify(new OrderStatusChangedNotification($order, $status));
                } catch (\Throwable $exception) {
                    report($exception);
                }
            });
        }
    }
}
