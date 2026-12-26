<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\{Invoice, LotusEvent, Order, OrderItem, Payment, StatusHistory};
use App\Notifications\InvoiceCreatedNotification;
use App\Services\{ImageStorageService, LotusOrders};
use App\Support\Lotus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LotusController extends Controller
{
    public function content()
    {
        return view('owner.lotus.content', [
            'events' => LotusEvent::latest()->paginate(15, pageName: 'events'),
            'proofs' => DB::table('lotus_proofs')->latest('id')->paginate(15, pageName: 'proofs'),
            'settings' => DB::table('lotus_settings')->pluck('value', 'key'),
        ]);
    }

    public function settings(Request $request, ImageStorageService $images)
    {
        $rules = ['qris' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120', 'remove_qris' => 'nullable|boolean'];
        foreach (['terms', 'refund', 'faq'] as $key) {
            $rules[$key] = 'required|string|max:15000';
        }
        foreach (Lotus::SIZES as $size) {
            $rules['shopee_'.$size] = 'nullable|url:https|max:500';
        }
        $data = $request->validate($rules);
        $newQr = $request->hasFile('qris')
            ? $images->storeWebp($request->file('qris'), 'lotus-qris', 'qris', 4096, ImageStorageService::LOSSLESS_WEBP)
            : null;
        try {
            $oldQr = DB::transaction(function () use ($data, $newQr) {
                $oldQr = DB::table('lotus_settings')->where('key', 'qris_image')->lockForUpdate()->value('value');
                foreach ($data as $key => $value) {
                    if (!in_array($key, ['qris', 'remove_qris'], true)) {
                        DB::table('lotus_settings')->updateOrInsert(['key' => $key], ['value' => $value ?? '']);
                    }
                }
                if ($newQr) {
                    DB::table('lotus_settings')->updateOrInsert(['key' => 'qris_image'], ['value' => $newQr]);
                } elseif (!empty($data['remove_qris'])) {
                    DB::table('lotus_settings')->where('key', 'qris_image')->delete();
                }

                return $oldQr;
            });
        } catch (\Throwable $exception) {
            $this->deleteImage($newQr, 'lotus-qris');
            throw $exception;
        }
        if ($oldQr && ($newQr || !empty($data['remove_qris']))) {
            $this->deleteImage($oldQr, 'lotus-qris');
        }
        return back()->with('success', 'Pengaturan Jajanan Lotus disimpan.');
    }

    public function event(Request $request, ImageStorageService $images, ?LotusEvent $event = null)
    {
        $data = $request->validate(['name' => 'required|string|max:160', 'description' => 'nullable|string|max:3000', 'image' => 'nullable|image|max:5120']);
        $event = $event?->exists ? $event : new LotusEvent;
        $old = $event->image_path;
        $new = $request->hasFile('image') ? $images->storeOptimized($request->file('image'), 'lotus-events', 'public', 1600)['path'] : null;
        $event->fill(['name' => $data['name'], 'description' => $data['description'] ?? null, 'active' => $request->boolean('active')]);
        if ($new) {
            $event->image_path = $new;
        }
        $event->save();
        if ($new && $old) {
            $this->deleteImage($old, 'lotus-events');
        }
        return back()->with('success', 'Event disimpan.');
    }

    public function destroyEvent(LotusEvent $event)
    {
        $path = $event->image_path;
        $event->delete();
        $this->deleteImage($path, 'lotus-events');
        return back()->with('success', 'Event dihapus. Produk tetap tersimpan.');
    }

    public function proof(Request $request, ImageStorageService $images, ?int $proof = null)
    {
        $old = $proof ? DB::table('lotus_proofs')->find($proof) : null;
        abort_if($proof && !$old, 404);
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(Lotus::PROOF_STAGES))],
            'caption' => 'required|string|max:500',
            'image' => [$old ? 'nullable' : 'required', 'image', 'max:5120'],
        ]);
        $path = $request->hasFile('image') ? $images->storeOptimized($request->file('image'), 'lotus-proofs', 'public', 1500)['path'] : $old->image_path;
        $fields = ['stage' => $data['stage'], 'caption' => $data['caption'], 'image_path' => $path, 'published' => $request->boolean('published'), 'updated_at' => now()];
        if ($old) {
            DB::table('lotus_proofs')->where('id', $proof)->update($fields);
            if ($old->image_path !== $path) {
                $this->deleteImage($old->image_path, 'lotus-proofs');
            }
        } else {
            DB::table('lotus_proofs')->insert($fields + ['created_at' => now()]);
        }
        return back()->with('success', 'Foto proof disimpan.');
    }

    public function bulkProof(Request $request, ImageStorageService $images)
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(Lotus::PROOF_STAGES))],
            'images' => ['required', 'array', 'list', 'max:'.Lotus::PROOF_UPLOAD_LIMIT],
            'images.*' => ['required', 'image', 'max:5120'],
            'captions' => ['required', 'array', 'list', 'max:'.Lotus::PROOF_UPLOAD_LIMIT],
            'captions.*' => ['required', 'string', 'max:500'],
            'published' => ['nullable', 'boolean'],
        ], [
            'images.required' => 'Pilih minimal satu foto.',
            'images.max' => 'Maksimal :max foto per unggahan.',
            'images.*.image' => 'Setiap file harus berupa gambar.',
            'images.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
            'captions.required' => 'Isi keterangan untuk setiap foto.',
            'captions.*.required' => 'Isi keterangan untuk setiap foto.',
        ]);

        if (count($data['images']) !== count($data['captions'])) {
            throw ValidationException::withMessages(['captions' => 'Jumlah keterangan harus sesuai dengan jumlah foto.']);
        }

        $now = now();
        $fields = [
            'stage' => $data['stage'],
            'published' => $request->boolean('published'),
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $rows = [];

        try {
            foreach ($data['images'] as $index => $file) {
                $path = $images->storeOptimized($file, 'lotus-proofs', 'public', 1500)['path'];
                $rows[] = $fields + ['image_path' => $path, 'caption' => $data['captions'][$index]];
            }

            DB::table('lotus_proofs')->insert($rows);
        } catch (\Throwable $exception) {
            foreach ($rows as $row) {
                $this->deleteImage($row['image_path'], 'lotus-proofs');
            }
            throw $exception;
        }

        return redirect()->to(route('owner.lotus.content').'#galeri-proof')
            ->with('success', count($rows).' foto proof disimpan.');
    }

    public function destroyProof(int $proof)
    {
        $row = DB::table('lotus_proofs')->find($proof);
        abort_unless($row, 404);
        DB::table('lotus_proofs')->where('id', $proof)->delete();
        $this->deleteImage($row->image_path, 'lotus-proofs');
        return back()->with('success', 'Foto proof dihapus.');
    }

    public function paymentTwo()
    {
        $orders = Order::with(['customer', 'items'])->whereNotIn('status', ['cancelled', 'refund', 'completed'])
            ->whereHas('invoices', fn ($query) => $query->where('status', 'paid')->where('type', 'full'))
            ->whereDoesntHave('invoices', fn ($query) => $query->where('payment_stage', 1)->where('status', '!=', 'paid'))
            ->whereDoesntHave('groupedInvoices', fn ($query) => $query->where('status', '!=', 'cancelled'))
            ->latest()->paginate(40);
        return view('owner.lotus.payment-two', compact('orders'));
    }

    public function issue(Request $request)
    {
        $data = $request->validate([
            'orders' => 'required|array|min:1|max:40', 'orders.*' => 'required|integer|distinct',
            'amount' => 'required|integer|min:1|max:999999999', 'deadline_at' => 'required|date|after:now',
            'package_size' => ['required', Rule::in(Lotus::SIZES)], 'shopee_url' => 'nullable|url:https|max:500',
            'notes' => 'required|string|max:2000',
        ]);
        $link = $data['shopee_url'] ?? Lotus::setting('shopee_'.$data['package_size']);
        abort_unless($link, 422, 'Isi tautan Shopee atau atur tautan untuk ukuran ini.');

        $actor = $request->user()->id;
        $invoice = DB::transaction(function () use ($data, $link, $actor) {
            $orders = Order::whereKey($data['orders'])->orderBy('id')->lockForUpdate()->get();
            abort_unless($orders->count() === count($data['orders']) && $orders->pluck('customer_id')->unique()->count() === 1, 422, 'Pilih pesanan dari satu customer.');
            foreach ($orders as $order) {
                abort_if(in_array($order->status, ['cancelled', 'refund', 'completed'], true) || $order->resold_at, 422, 'Ada pesanan yang sudah ditutup.');
                abort_unless($order->invoices()->where('status', 'paid')->where('type', 'full')->exists()
                    && !$order->invoices()->where('payment_stage', 1)->where('status', '!=', 'paid')->exists(),
                    422, 'Lunasi pembayaran awal terlebih dahulu.');
                abort_if($order->groupedInvoices()->where('status', '!=', 'cancelled')->exists(), 422, 'Pesanan sudah masuk tagihan payment 2.');
            }
            $invoice = Invoice::create([
                'customer_id' => $orders->first()->customer_id, 'invoice_number' => 'INV-P2-'.Str::upper(Str::random(12)),
                'type' => 'pelunasan', 'payment_stage' => 2, 'amount' => $data['amount'], 'status' => 'unpaid',
                'deadline_at' => $data['deadline_at'], 'package_size' => $data['package_size'],
                'shopee_url' => $link, 'notes' => $data['notes'],
            ]);
            $invoice->groupedOrders()->attach($orders->modelKeys());
            foreach ($orders as $order) {
                StatusHistory::create([
                    'entity_type' => 'order', 'entity_id' => $order->id, 'from_status' => $order->status,
                    'to_status' => 'up_tax', 'notes' => 'Payment 2 diterbitkan.', 'changed_by' => $actor, 'changed_at' => now(),
                ]);
            }
            return $invoice;
        }, 3);
        try {
            $invoice->customer?->notify(new InvoiceCreatedNotification($invoice));
        } catch (\Throwable $exception) {
            report($exception);
        }
        return redirect()->route('owner.invoices.index')->with('success', 'Tagihan payment 2 dibuat.');
    }

    public function complete(Request $request, Order $order, LotusOrders $flow)
    {
        DB::transaction(function () use ($request, $order, $flow) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($order->fulfillment_choice && !$order->shopee_checked_out_at && !in_array($order->status, ['cancelled', 'refund'], true), 422);
            $order->update(['shopee_checked_out_at' => now(), 'completed_at' => now()]);
            $flow->recordStatus($order, 'completed', 'Checkout Shopee dicatat oleh owner.', $request->user()->id);
        }, 3);
        return back()->with('success', 'Checkout Shopee dicatat. Pesanan selesai.');
    }

    public function cancel(Request $request, Order $order, OrderItem $item, LotusOrders $flow)
    {
        $data = $request->validate(['qty' => 'required|integer|min:1', 'action' => 'required|in:cancel,refund', 'note' => 'required|string|max:1500']);
        abort_unless($item->order_id === $order->id, 404);
        DB::transaction(function () use ($request, $order, $item, $flow, $data) {
            $invoices = Invoice::where(fn ($query) => $query->where('order_id', $order->id)
                ->orWhereHas('groupedOrders', fn ($q) => $q->where('orders.id', $order->id)))
                ->orderBy('id')->lockForUpdate()->get();
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $item = $order->items()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            abort_if($data['qty'] > $item->qty - $item->cancelled_qty - $item->refunded_qty, 422, 'Jumlah melebihi sisa barang.');
            abort_if($invoices->contains('status', 'pending'), 422, 'Selesaikan pemeriksaan bukti pembayaran sebelum membatalkan barang.');
            $refund = $data['action'] === 'refund';
            $paid = $invoices->contains(fn (Invoice $i) => $i->paid_amount > 0 || $i->status === 'paid');
            abort_if($paid && !$refund, 422, 'Untuk barang yang sudah dibayar, catat refund.');
            abort_if(!$paid && $refund, 422, 'Belum ada pembayaran yang dapat direfund.');
            foreach ($invoices as $invoice) {
                if (in_array($invoice->status, ['paid', 'cancelled'], true)) {
                    continue;
                }
                abort_if($invoice->paid_amount > 0, 422, 'Tagihan dengan pembayaran sebagian perlu diperiksa sebelum pembatalan.');
                if ($invoice->payment_stage === 1 && $item->unit_price_idr) {
                    $remaining = max(0, $invoice->amount - $item->unit_price_idr * $data['qty']);
                    $invoice->update(['amount' => $remaining ?: $invoice->amount, 'status' => $remaining ? $invoice->status : 'cancelled']);
                } else {
                    abort(422, 'Batalkan atau sesuaikan dahulu tagihan lain yang masih aktif sebelum membatalkan barang.');
                }
            }
            $flow->cancelQuantity($order, $item, $data['qty'], $refund, $data['note']);
            if (!$order->items()->whereRaw('qty > cancelled_qty + refunded_qty')->exists()) {
                $status = $order->items()->where('refunded_qty', '>', 0)->exists() ? 'refund' : 'cancelled';
                $flow->recordStatus($order, $status, $data['note'], $request->user()->id);
            }
        }, 3);
        return back()->with('success', 'Pembatalan atau refund dicatat. Histori pembayaran tetap tersedia.');
    }

    public function reopenProof(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            abort_unless($payment->status === 'rejected', 422, 'Hanya bukti ditolak yang bisa dibuka ulang.');
            $invoices = Invoice::whereKey($payment->invoices()->pluck('invoices.id'))
                ->orderBy('id')->lockForUpdate()->get()
                ->filter(fn (Invoice $invoice) => $invoice->payment_stage && in_array($invoice->status, ['unpaid', 'partial', 'overdue'], true));
            abort_if($invoices->isEmpty(), 422, 'Tidak ada tagihan aktif untuk bukti ini.');
            abort_if($invoices->contains(fn (Invoice $invoice) =>
                !$invoice->proof_retry_until || $invoice->proof_retry_until->isFuture()
                || $invoice->payments()->where('payments.id', '>', $payment->id)->exists()
            ), 422, 'Gunakan bukti terakhir setelah waktu unggah ulang berakhir.');
            foreach ($invoices as $invoice) {
                $invoice->update(['proof_retry_until' => now()->addDay()]);
            }
        }, 3);

        return back()->with('success', 'Waktu unggah ulang dibuka selama 24 jam. Hubungi customer secara pribadi.');
    }

    public function contact(Invoice $invoice)
    {
        abort_unless($invoice->payment_stage === 2 && $invoice->deadline_at && $invoice->deadline_at->isPast() && !in_array($invoice->status, ['paid', 'cancelled'], true), 422);
        $month = 1;
        while ($invoice->deadline_at->copy()->addMonthsNoOverflow($month)->lte(now()) && $month < 7) {
            $month++;
        }
        abort_if($month > 6, 422, 'Enam periode sudah terlewati.');
        DB::table('lotus_personal_contacts')->insertOrIgnore(['invoice_id' => $invoice->id, 'period' => $month, 'contacted_at' => now()]);
        return back()->with('success', 'Pengingat pribadi bulan '.$month.' dicatat.');
    }

    public function resale(Request $request, Invoice $invoice, LotusOrders $flow)
    {
        DB::transaction(function () use ($request, $invoice, $flow) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless($invoice->payment_stage === 2 && $invoice->deadline_at
                && $invoice->deadline_at->copy()->addMonthsNoOverflow(6)->lte(now()) && $invoice->paid_amount === 0
                && in_array($invoice->status, ['unpaid', 'overdue'], true)
                && DB::table('lotus_personal_contacts')->where('invoice_id', $invoice->id)->count() === 6,
                422, 'Pengalihan baru bisa dicatat setelah enam bulan dan enam pengingat pribadi.');
            foreach ($invoice->relatedOrders() as $order) {
                $order->update(['resold_at' => now()]);
                $flow->recordStatus($order, 'unclaimed', 'Dijual kembali. Jika customer kembali menagih, refund manual 70% dari harga barang payment 1.', $request->user()->id);
            }
            $invoice->update(['status' => 'cancelled']);
        }, 3);
        return back()->with('success', 'Pengalihan dicatat. Refund 70% ditangani manual jika customer kembali menagih.');
    }

    private function deleteImage(?string $path, string $directory): void
    {
        if ($path && str_starts_with($path, $directory.'/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
