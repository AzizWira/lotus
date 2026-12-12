<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Notifications\LotusReminder;
use App\Services\LotusOrders;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RunLotusDeadlines extends Command
{
    protected $signature = 'lotus:deadlines';
    protected $description = 'Tangani batas payment 1 dan pengingat payment 2';

    public function handle(LotusOrders $orders): int
    {
        $groups = DB::table('orders')->join('invoices', 'invoices.order_id', '=', 'orders.id')
            ->whereNotNull('orders.checkout_group')->whereNull('orders.deleted_at')->whereNull('invoices.deleted_at')
            ->where('invoices.payment_stage', 1)->where('invoices.status', 'unpaid')
            ->whereNull('invoices.proof_retry_until')
            ->where('invoices.deadline_at', '<=', now())
            ->distinct()->pluck('orders.checkout_group');
        foreach ($groups as $group) {
            $orders->expire($group);
        }

        Invoice::where('payment_stage', 2)->whereNotNull('deadline_at')
            ->whereIn('status', ['unpaid', 'partial', 'overdue', 'paid'])
            ->where('deadline_at', '<=', now()->addDay())
            ->with(['order', 'groupedOrders', 'customer'])->chunkById(150, function ($invoices) {
                foreach ($invoices as $invoice) {
                    $invoice->recalculatePenalty();
                    $this->remind($invoice);
                }
            });
        return self::SUCCESS;
    }

    private function remind(Invoice $invoice): void
    {
        if (!$invoice->customer?->active) {
            return;
        }
        $deadline = $invoice->deadline_at;
        $now = now();
        $kind = null;
        $month = 0;
        if ($invoice->status !== 'paid' && $now->lt($deadline)) {
            $kind = 'h1';
        } elseif ($now->gte($deadline->copy()->addMonthNoOverflow())) {
            $month = (int) $deadline->diffInMonths($now);
            while ($deadline->copy()->addMonthsNoOverflow($month + 1)->lte($now)) {
                $month++;
            }
            if ($deadline->copy()->addMonthsNoOverflow($month)->gt($now)) {
                $month--;
            }
            $kind = $invoice->status === 'paid' ? 'shipping' : 'overdue';
            $active = $invoice->relatedOrders()->reject(fn ($order) => in_array($order->status, ['cancelled', 'refund'], true) || $order->resold_at);
            if ($active->isEmpty() || ($kind === 'shipping' && !$active->contains(fn ($order) => !$order->shopee_checked_out_at))) {
                return;
            }
        }
        if (!$kind) {
            return;
        }
        DB::transaction(function () use ($invoice, $kind, $month) {
            $current = Invoice::whereKey($invoice->id)->lockForUpdate()->first();
            if (!$current || ($kind === 'shipping' ? $current->status !== 'paid' : !in_array($current->status, ['unpaid', 'partial', 'overdue'], true))) {
                return;
            }
            $inserted = DB::table('lotus_reminders')->insertOrIgnore([
                'invoice_id' => $invoice->id, 'kind' => $kind, 'period' => $month, 'sent_at' => now(),
            ]);
            if ($inserted) {
                $invoice->customer->notify(new LotusReminder($invoice, $kind, $month));
            }
        });
    }
}
