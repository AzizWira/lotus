<?php

namespace Tests\Feature;

use App\Models\{Country, Invoice, Order, Payment, Product, User};
use App\Notifications\LotusReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Notification, Queue, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

class LotusWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Notification::fake();
    }

    public function test_checkout_rejects_mixed_products_and_expires_unpaid_ready_stock(): void
    {
        $customer = User::factory()->create();
        $country = Country::create(['code' => 'ID', 'name' => 'Indonesia', 'currency_code' => 'IDR', 'rate' => 1, 'active' => true]);
        $po = Product::create(['country_id' => $country->id, 'type' => 'po', 'name' => 'PO Lotus', 'slug' => 'po-lotus', 'active' => true]);
        $poVariant = $po->variants()->create(['name' => 'PO', 'price_idr' => 20000, 'active' => true]);
        $ready = Product::create(['country_id' => $country->id, 'type' => 'ready', 'name' => 'Ready Lotus', 'slug' => 'ready-lotus', 'active' => true, 'benefit_required' => true]);
        $variant = $ready->variants()->create(['name' => 'Ready', 'price_idr' => 30000, 'active' => true, 'stock' => 5]);
        $second = $ready->variants()->create(['name' => 'Ready kedua', 'price_idr' => 40000, 'active' => true, 'stock' => 3]);

        $this->actingAs($customer)->withSession(['acting_as' => 'customer', 'cart' => [$poVariant->id => 1, $variant->id => 1]])
            ->post(route('checkout.store'), ['agree' => 1])->assertSessionHasErrors('cart');

        $this->withSession(['cart' => [$variant->id => 2, $second->id => 1]])
            ->post(route('checkout.store'), ['agree' => 1])->assertSessionHasErrors('benefits.'.$variant->id);
        $this->post(route('checkout.store'), ['agree' => 1, 'benefits' => [$variant->id => 'Batch A', $second->id => 'Batch B']])
            ->assertRedirect(route('customer.orders.index'));
        $this->assertDatabaseHas('order_items', ['product_variant_id' => $variant->id, 'benefit' => 'Batch A']);
        $this->assertEquals(3, $variant->fresh()->stock);
        $this->assertEquals(2, Invoice::where('payment_stage', 1)->count());
        $this->assertCount(1, Order::pluck('checkout_group')->unique());

        $this->travel(121)->minutes();
        $this->artisan('lotus:deadlines')->assertSuccessful();
        $this->artisan('lotus:deadlines')->assertSuccessful();
        $this->assertEquals(5, $variant->fresh()->stock);
        $this->assertEquals(3, $second->fresh()->stock);
        $this->assertEquals(2, Invoice::where('status', 'cancelled')->count());
        $this->assertEquals(2, Order::where('status', 'cancelled')->count());
    }

    public function test_qris_pending_rejection_retry_and_approval_keep_penalty_and_set_timbun(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $owner = User::factory()->create(['role' => 'owner']);
        $order = $this->order($customer);
        $invoice = $this->invoice($customer, ['amount' => 783000, 'deadline_at' => now()->subDays(7)]);
        $invoice->groupedOrders()->attach($order);
        DB::table('lotus_settings')->insert(['key' => 'qris_image', 'value' => 'demo.svg']);
        $submit = fn () => $this->actingAs($customer)->withSession(['acting_as' => 'customer'])
            ->post(route('customer.payments.store'), [
                'invoice_ids' => [$invoice->id], 'method' => 'qris', 'fulfillment_choice' => 'hold',
                'proof' => UploadedFile::fake()->image('bukti.png'),
            ]);

        $submit()->assertSessionHasNoErrors()->assertRedirect(route('customer.invoices.index'));
        $payment = Payment::latest('id')->firstOrFail();
        $this->assertSame(792370, (int) $payment->amount);
        $this->assertSame(2370, (int) $payment->method_fee);
        $this->assertSame('pending', $invoice->fresh()->status);
        $this->assertNull($order->fresh()->fulfillment_choice);

        $this->actingAs($owner)->withSession(['acting_as' => 'owner'])
            ->post(route('owner.payments.reject', $payment), ['reason' => 'Foto buram'])->assertRedirect();
        $this->assertTrue($invoice->fresh()->proof_retry_until->isFuture());
        $this->travel(2)->days();
        $submit()->assertSessionHasErrors('proof');

        $this->actingAs($owner)->withSession(['acting_as' => 'owner'])
            ->post(route('owner.lotus.reopen-proof', $payment))->assertSessionHasNoErrors()->assertRedirect();
        $submit()->assertSessionHasNoErrors();
        $payment = Payment::latest('id')->firstOrFail();
        $this->actingAs($owner)->withSession(['acting_as' => 'owner'])
            ->post(route('owner.payments.approve', $payment))->assertRedirect();
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(7000, $invoice->penalty_amount);
        $this->assertSame(790000, $invoice->paid_amount);
        $this->assertSame('hold', $order->fresh()->fulfillment_choice);
        $this->assertSame('arrived_indo', $order->fresh()->status);
        $this->post(route('owner.lotus.complete', $order))->assertRedirect();
        $this->assertSame('completed', $order->fresh()->status);
    }

    public function test_h1_and_monthly_reminders_are_distinct_and_deduplicated(): void
    {
        $customer = User::factory()->create();
        $dueSoon = $this->invoice($customer, ['deadline_at' => now()->addHours(23)]);
        $late = $this->invoice($customer, ['deadline_at' => now()->subDays(45)]);
        $paid = $this->invoice($customer, ['deadline_at' => now()->subDays(45), 'status' => 'paid', 'paid_amount' => 50000]);
        $late->groupedOrders()->attach($this->order($customer));
        $paid->groupedOrders()->attach($this->order($customer, ['fulfillment_choice' => 'hold']));
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('lotus:deadlines')->assertSuccessful();
        }
        foreach ([[$dueSoon, 'h1'], [$late, 'overdue'], [$paid, 'shipping']] as [$invoice, $kind]) {
            $this->assertDatabaseHas('lotus_reminders', ['invoice_id' => $invoice->id, 'kind' => $kind]);
        }
        $this->assertCount(3, Notification::sent($customer, LotusReminder::class));
        $this->assertSame(15000, $late->fresh()->penalty_amount);
        $this->travel(45)->days();
        $this->assertSame(15000, $late->recalculatePenalty());
    }

    public function test_owner_issues_grouped_payment_two_and_refunds_only_selected_quantity(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create();
        $orders = collect([$this->order($customer), $this->order($customer)]);
        foreach ($orders as $order) {
            $order->items()->create(['item_name' => 'Photocard', 'qty' => 2, 'unit_price_idr' => 50000, 'subtotal_idr' => 100000]);
            $this->invoice($customer, ['payment_stage' => 1, 'type' => 'full', 'order_id' => $order->id, 'amount' => 100000, 'paid_amount' => 100000, 'status' => 'paid']);
        }

        $this->actingAs($owner)->withSession(['acting_as' => 'owner'])
            ->post(route('owner.lotus.issue'), [
                'orders' => $orders->pluck('id')->all(), 'amount' => 60000, 'deadline_at' => now()->addDay()->toDateTimeString(),
                'package_size' => 'small', 'shopee_url' => 'https://example.com/lotus', 'notes' => 'Tax dan ongkir internasional',
            ])->assertSessionHasNoErrors()->assertRedirect(route('owner.invoices.index'));
        $invoice = Invoice::where('payment_stage', 2)->sole();
        $this->assertCount(2, $invoice->groupedOrders);
        $this->assertSame('https://example.com/lotus', $invoice->shopee_url);
        $this->assertDatabaseHas('status_histories', ['entity_id' => $orders->first()->id, 'to_status' => 'up_tax']);

        $invoice->update(['status' => 'paid', 'paid_amount' => 60000]);
        $order = $orders->first();
        $item = $order->items()->sole();
        $this->post(route('owner.lotus.cancel', [$order, $item]), [
            'qty' => 1, 'action' => 'refund', 'note' => 'Rp50.000 ditransfer karena satu barang kosong.',
        ])->assertRedirect();
        $this->assertSame(1, (int) $item->fresh()->refunded_qty);
        $this->assertSame('arrived_indo', $orders->last()->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->delete(route('owner.orders.destroy', $order))->assertSessionHasErrors('order');
        $order->update(['status' => 'completed']);
        $this->delete(route('owner.orders.destroy', $order))->assertRedirect(route('owner.orders.index'));
        $this->assertSoftDeleted($order);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertCount(1, $invoice->fresh()->groupedOrders);
    }

    private function order(User $customer, array $attributes = []): Order
    {
        return Order::create($attributes + [
            'customer_id' => $customer->id, 'order_number' => 'TEST-'.Str::random(12),
            'source_type' => 'batch', 'status' => 'arrived_indo',
        ]);
    }

    private function invoice(User $customer, array $attributes = []): Invoice
    {
        return Invoice::create($attributes + [
            'customer_id' => $customer->id, 'invoice_number' => 'TEST-'.Str::random(12),
            'payment_stage' => 2, 'type' => 'pelunasan', 'amount' => 50000, 'status' => 'unpaid',
        ]);
    }
}
