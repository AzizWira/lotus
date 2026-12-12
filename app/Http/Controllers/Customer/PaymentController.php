<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\{BankAccount, Invoice, Payment, PaymentProof, User};
use App\Notifications\{PaymentSubmittedCustomerNotification, PaymentSubmittedNotification};
use App\Services\ImageStorageService;
use App\Support\Lotus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function create(Request $request)
    {
        $ids = collect((array) $request->query('invoice_ids', []))
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return redirect()->route('customer.invoices.index')->withErrors(['invoice_ids' => 'Pilih minimal satu tagihan.']);
        }

        $invoices = $request->user()->invoices()
            ->whereIn('id', $ids)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->get();

        foreach ($invoices as $invoice) {
            $invoice->recalculatePenalty();
        }

        if ($invoices->count() !== $ids->count()) {
            return redirect()->route('customer.invoices.index')->withErrors([
                'invoice_ids' => 'Ada tagihan yang tidak tersedia, bukan milik akunmu, atau sedang diproses.',
            ]);
        }

        $total = $invoices->sum(fn ($invoice) => $invoice->outstanding());
        $banks = BankAccount::where('active', true)->orderBy('bank_name')->get();

        $groups = $invoices->where('payment_stage', 1)->map(fn (Invoice $invoice) => $invoice->order?->checkout_group)->filter()->unique();
        if ($groups->isNotEmpty()) {
            $siblings = $request->user()->invoices()->where('payment_stage', 1)
                ->whereHas('order', fn ($q) => $q->whereIn('checkout_group', $groups))
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])->get();
            $invoices = $invoices->merge($siblings);
            $total = $invoices->sum(fn (Invoice $invoice) => $invoice->outstanding());
        }
        $qris = Lotus::setting('qris_image');
        $paymentTwo = $invoices->contains(fn (Invoice $invoice) => $invoice->payment_stage === 2);
        $imageOnly = $invoices->contains(fn (Invoice $invoice) => $invoice->payment_stage !== null);

        return view('customer.payments.create', compact('invoices', 'total', 'banks', 'qris', 'paymentTwo', 'imageOnly'));
    }

    public function store(Request $request, ImageStorageService $images)
    {
        $data = $request->validate([
            'invoice_ids' => ['required', 'array', 'min:1', 'max:50'],
            'invoice_ids.*' => ['required', 'integer', 'distinct'],
            'method' => ['nullable', 'in:bank,qris'],
            'qris_split' => ['nullable', 'boolean'],
            'fulfillment_choice' => ['nullable', 'in:ship,hold'],
            'bank_account_id' => [$request->input('method') === 'qris' ? 'nullable' : 'required', 'integer', \Illuminate\Validation\Rule::exists('bank_accounts','id')->where(fn($q)=>$q->where('active',true))],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $invoiceIds = collect($data['invoice_ids'])->map(fn ($id) => (int) $id)->unique()->values();
        $file = $request->file('proof');
        $storedPath = null;

        try {
            $payment = DB::transaction(function () use ($request, $invoiceIds, $file, $data, $images, &$storedPath) {
                $invoices = $request->user()->invoices()
                    ->whereIn('id', $invoiceIds)
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($invoices->count() !== $invoiceIds->count()) {
                    throw ValidationException::withMessages([
                        'invoice_ids' => 'Ada tagihan yang sudah berubah status atau sedang diproses. Muat ulang halaman lalu coba lagi.',
                    ]);
                }

                $method = $data['method'] ?? 'bank';
                if ($method === 'qris' && !Lotus::setting('qris_image')) {
                    throw ValidationException::withMessages(['method' => 'QRIS belum tersedia.']);
                }
                $choice = $data['fulfillment_choice'] ?? null;
                foreach ($invoices as $invoice) {
                    $limit = $invoice->proof_retry_until ?? ($invoice->payment_stage === 1 ? $invoice->deadline_at : null);
                    if ($limit && now()->gte($limit)) {
                        throw ValidationException::withMessages(['proof' => 'Batas unggah bukti sudah lewat. Hubungi admin.']);
                    }
                    if ($invoice->payment_stage === 2 && !$choice) {
                        throw ValidationException::withMessages(['fulfillment_choice' => 'Pilih checkout Shopee atau timbun.']);
                    }
                    if (($method === 'qris' || $invoice->payment_stage !== null) && !str_starts_with((string) $file->getMimeType(), 'image/')) {
                        throw ValidationException::withMessages(['proof' => 'Unggah satu foto. Gabungkan beberapa bukti menjadi satu gambar.']);
                    }
                    $invoice->recalculatePenalty();
                }
                $groups = $invoices->where('payment_stage', 1)->map(fn (Invoice $invoice) => $invoice->order?->checkout_group)->filter()->unique();
                foreach ($groups as $group) {
                    $required = Invoice::where('payment_stage', 1)
                        ->whereHas('order', fn ($q) => $q->where('checkout_group', $group))
                        ->whereIn('status', ['unpaid', 'partial', 'overdue'])->pluck('id');
                    if ($required->diff($invoiceIds)->isNotEmpty()) {
                        throw ValidationException::withMessages(['invoice_ids' => 'Pilih semua tagihan pembayaran awal dari checkout yang sama.']);
                    }
                }

                $expected = (int) $invoices->sum(fn ($invoice) => $invoice->outstanding());
                if ($expected <= 0) {
                    throw ValidationException::withMessages(['invoice_ids' => 'Tagihan yang dipilih sudah tidak memiliki sisa pembayaran.']);
                }

                $fee = $method === 'qris' ? Lotus::qrisFee($expected, (bool) ($data['qris_split'] ?? false)) : 0;
                $payment = Payment::create([
                    'customer_id' => $request->user()->id,
                    'bank_account_id' => $method === 'bank' ? $data['bank_account_id'] : null,
                    'lotus_method' => $method,
                    'method_fee' => $fee,
                    'fulfillment_choice' => $choice,
                    'payment_number' => $this->generatePaymentNumber(),
                    'amount' => $expected + $fee,
                    'status' => 'pending',
                    'submitted_at' => now(),
                ]);

                foreach ($invoices as $invoice) {
                    $allocation = $invoice->outstanding();
                    $payment->invoices()->attach($invoice->id, ['allocated_amount' => $allocation]);
                    $invoice->update(['status' => 'pending', 'proof_retry_until' => null,
                        'penalty_frozen_at' => $invoice->payment_stage === 2 ? ($invoice->penalty_frozen_at ?? now()) : null]);
                }

                if (str_starts_with((string) $file->getMimeType(), 'image/')) {
                    $stored = $images->storeOptimized($file, 'payment-proofs', 'local', 1800, 82);
                    $storedPath = $stored['path'];
                    $storedMime = $stored['mime_type'];
                    $storedSize = $stored['size'];
                } else {
                    $storedPath = $file->store('payment-proofs');
                    $storedMime = $file->getMimeType();
                    $storedSize = \Illuminate\Support\Facades\Storage::size($storedPath);
                }

                PaymentProof::create([
                    'payment_id' => $payment->id,
                    'path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $storedMime,
                    'size' => $storedSize,
                ]);

                return $payment;
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                \Illuminate\Support\Facades\Storage::delete($storedPath);
            }
            throw $e;
        }

        try {
            $request->user()->notify(new PaymentSubmittedCustomerNotification($payment));
            User::where('role', 'owner')->where('active', true)->get()
                ->each->notify(new PaymentSubmittedNotification($payment));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()
            ->route('customer.invoices.index')
            ->with('success', 'Bukti pembayaran sudah dikirim dan menunggu verifikasi.');
    }

    private function generatePaymentNumber(): string
    {
        do {
            $number = 'PAY-' . now()->format('ymd') . '-' . strtoupper(Str::random(7));
        } while (Payment::where('payment_number', $number)->exists());

        return $number;
    }
}
