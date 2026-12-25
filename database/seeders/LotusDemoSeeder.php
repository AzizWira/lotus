<?php

namespace Database\Seeders;

use App\Models\{Batch, Invoice, LotusEvent, Order, Payment, Product, StatusHistory, User};
use App\Support\{Lotus, LotusArtwork};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Storage};

class LotusDemoSeeder extends Seeder
{
    public function run(): void
    {
        $event = LotusEvent::updateOrCreate(['name' => 'Lotus Wishlist Festival'], [
            'description' => 'Koleksi contoh untuk mencoba alur pre-order Jajanan Lotus.',
            'image_path' => LotusArtwork::EVENT,
            'active' => true,
        ]);

        $merch = Product::where('slug', 'like', 'demo-%')->orderBy('id')->get();
        foreach ($merch as $index => $product) {
            $product->update([
                'lotus_event_id' => $product->type === 'po' ? $event->id : null,
                'payment_scheme' => ['type' => 'full'],
                'fandom' => ['LADS', 'Genshin', 'HSR', 'Anime'][$index % 4],
                'merch_type' => $index % 2 === 0 ? 'official' : 'fanmerch',
                'ready_location' => $product->type === 'ready' ? ($index % 2 === 0 ? 'CN' : 'INA') : null,
                'benefit_required' => $index === 0,
            ]);
        }

        foreach (['co', 'cn', 'ina'] as $stage) {
            DB::table('lotus_proofs')->updateOrInsert(['stage' => $stage, 'caption' => 'Contoh foto album '.$stage], [
                'image_path' => LotusArtwork::PARCEL, 'published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (['small', 'medium', 'big'] as $size) {
            DB::table('lotus_settings')->insertOrIgnore(['key' => 'shopee_'.$size, 'value' => 'https://example.com/lotus-demo/'.$size]);
        }
        Storage::disk('public')->put('lotus-qris/demo.svg', file_get_contents(public_path('images/lotus-qris-demo.svg')));
        DB::table('lotus_settings')->insertOrIgnore(['key' => 'qris_image', 'value' => 'lotus-qris/demo.svg']);

        $customer = User::where('email', 'demo.naya@example.com')->firstOrFail();
        $customer->customerProfile()->update(['x_account' => '@naya_demo', 'address' => 'Alamat contoh, Medan']);
        $batch = Batch::whereHas('country', fn ($q) => $q->where('code', 'CH'))->firstOrFail();
        $cases = [
            'TAGIH' => ['unpaid', null, null, 50000],
            'TIMBUN' => ['paid', 'hold', 'approved', 50000],
            'KIRIM' => ['paid', 'ship', 'approved', 50000],
            'PERIKSA' => ['pending', 'ship', 'pending', 790000],
            'ULANG' => ['unpaid', 'hold', 'rejected', 50000],
        ];
        foreach ($cases as $label => [$status, $choice, $paymentStatus, $amount]) {
            $orders = [];
            foreach (['Photocard', 'Acrylic stand'] as $index => $name) {
                $order = Order::updateOrCreate(['order_number' => 'ORD-LOTUS-DEMO-'.$label.'-'.$index], [
                    'customer_id' => $customer->id, 'batch_id' => $batch->id, 'go_group_id' => $batch->go_group_id,
                    'source_type' => 'batch', 'status' => 'arrived_indo', 'currency_code' => 'CNY',
                    'fulfillment_choice' => $status === 'paid' ? $choice : null, 'notes' => 'Contoh transaksi Lotus',
                ]);
                $orders[] = $order->id;
                foreach (['ordered', 'arrived_wh', 'otw_indo', 'arrived_indo', 'up_tax'] as $step => $stage) {
                    StatusHistory::firstOrCreate(['entity_type' => 'order', 'entity_id' => $order->id, 'to_status' => $stage], [
                        'changed_at' => now()->subDays(5 - $step), 'notes' => 'Contoh perjalanan barang.',
                    ]);
                }
                $order->items()->updateOrCreate(['item_name' => $name.' Demo Lotus'], [
                    'qty' => 2, 'description_type' => 'Official merch', 'unit_price_idr' => 65000,
                    'subtotal_idr' => 130000, 'benefit' => 'Benefit karakter pilihan, Batch 01',
                    'refunded_qty' => $label === 'KIRIM' && $index === 1 ? 1 : 0,
                    'refund_note' => $label === 'KIRIM' && $index === 1 ? 'Contoh: refund satu pcs karena stok kosong.' : null,
                ]);
                Invoice::updateOrCreate(['invoice_number' => 'INV-LOTUS-P1-'.$label.'-'.$index], [
                    'customer_id' => $customer->id, 'order_id' => $order->id, 'payment_stage' => 1,
                    'type' => 'full', 'amount' => 130000, 'paid_amount' => 130000, 'status' => 'paid',
                ]);
            }
            $invoice = Invoice::updateOrCreate(['invoice_number' => 'INV-LOTUS-P2-'.$label], [
                'customer_id' => $customer->id, 'type' => 'pelunasan', 'payment_stage' => 2,
                'amount' => $amount, 'paid_amount' => $status === 'paid' ? $amount : 0, 'status' => $status,
                'proof_retry_until' => $paymentStatus === 'rejected' ? now()->addDay() : null,
                'penalty_frozen_at' => $paymentStatus ? now() : null,
                'deadline_at' => $status === 'paid' ? now()->subDays(3) : now()->addDays(2),
                'package_size' => 'medium', 'shopee_url' => 'https://example.com/lotus-demo/medium',
                'notes' => $label === 'PERIKSA'
                    ? 'Contoh biaya pengiriman dan tax gabungan Rp790.000. Link Shopee hanya contoh.'
                    : 'Contoh biaya tax Rp30.000 dan ongkir internasional Rp20.000. Link Shopee hanya contoh.',
            ]);
            $invoice->groupedOrders()->sync($orders);
            if ($paymentStatus) {
                $this->seedProof($invoice, $label, $choice, $paymentStatus);
            }
        }
    }

    private function seedProof(Invoice $invoice, string $label, string $choice, string $status): void
    {
        $fee = Lotus::qrisFee($invoice->amount);
        $payment = Payment::updateOrCreate(['payment_number' => 'PAY-LOTUS-DEMO-'.$label], [
            'customer_id' => $invoice->customer_id, 'lotus_method' => 'qris', 'method_fee' => $fee,
            'fulfillment_choice' => $choice, 'amount' => $invoice->amount + $fee, 'status' => $status,
            'submitted_at' => now()->subHour(), 'verified_at' => $status === 'pending' ? null : now(),
            'verified_by' => $status === 'pending' ? null : User::where('role', 'owner')->value('id'),
            'rejection_reason' => $status === 'rejected' ? 'Contoh: foto bukti buram. Mohon unggah ulang.' : null,
        ]);
        $payment->invoices()->sync([$invoice->id => ['allocated_amount' => $invoice->amount]]);
        $path = 'demo/lotus-proof.png';
        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            $disk->put($path, file_get_contents(public_path('images/lotus-proof-demo.png')));
        }
        $payment->proofs()->updateOrCreate(['path' => $path], [
            'original_name' => 'contoh-bukti.png', 'mime_type' => 'image/png', 'size' => $disk->size($path),
        ]);
    }
}
