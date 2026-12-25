<?php

namespace Tests\Feature;

use App\Models\{Batch, Invoice, LotusEvent, OrderAdjustment, Payment, Product, Shipment, User};
use Database\Seeders\DatabaseSeeder;
use App\Support\LotusArtwork;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_is_coherent(): void
    {
        putenv('OWNER_EMAIL=owner.seed@test.local');
        putenv('OWNER_PASSWORD=OwnerSeedPassword123!');
        putenv('OWNER_NAME=Owner Seed');
        putenv('SEED_DEMO_DATA=true');
        putenv('DEMO_PASSWORD=DemoENCOER2026!');

        $_ENV['OWNER_EMAIL'] = 'owner.seed@test.local';
        $_ENV['OWNER_PASSWORD'] = 'OwnerSeedPassword123!';
        $_ENV['OWNER_NAME'] = 'Owner Seed';
        $_ENV['SEED_DEMO_DATA'] = 'true';
        $_ENV['DEMO_PASSWORD'] = 'DemoENCOER2026!';

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin.demo@example.com', 'role' => 'customer', 'admin_enabled' => 1]);
        $this->assertDatabaseHas('users', ['email' => 'demo.naya@example.com', 'role' => 'customer']);
        $this->assertDatabaseHas('products', ['name' => 'CORTIS 2nd EP Album [GREENGREEN]', 'type' => 'po']);
        $this->assertDatabaseHas('product_variants', ['source_label' => 'Korean Web', 'name' => 'Photobook Ver', 'dp_amount_idr' => 250000]);
        $this->assertDatabaseHas('shipping_options', ['label' => 'Free Shipping', 'amount_foreign' => 0]);
        $this->assertDatabaseHas('invoices', ['invoice_number' => 'INV-DEMO-B-002', 'status' => 'overdue', 'payment_stage' => 2, 'penalty_amount' => 2000]);
        $this->assertDatabaseHas('payments', ['payment_number' => 'PAY-DEMO-PENDING-001', 'status' => 'pending']);
        $this->assertDatabaseHas('invoices', ['invoice_number' => 'INV-DEMO-KRG-001', 'type' => 'kekurangan', 'amount' => 50000]);
        $this->assertTrue(OrderAdjustment::where('legacy_key', 'DEMO-KRG-001')->exists());

        foreach (Batch::with('warehouse')->get() as $batch) {
            if ($batch->warehouse) {
                $this->assertSame($batch->country_id, $batch->warehouse->country_id, 'Warehouse demo harus sesuai negara Batch.');
            }

            $this->assertTrue(
                Shipment::where('source_type', 'batch')->where('source_id', $batch->id)->exists(),
                'Setiap Batch demo harus memiliki tracking publik yang tersinkron.'
            );
        }

        $this->assertDatabaseHas('invoices', ['invoice_number' => 'INV-DEMO-PO-001', 'type' => 'full', 'amount' => 241000]);
        $this->assertDatabaseMissing('invoices', ['type' => 'dp']);
        $event = LotusEvent::firstOrFail();
        $invoice = Invoice::where('invoice_number', 'INV-LOTUS-P2-TAGIH')->firstOrFail();
        $payment = Payment::where('payment_number', 'PAY-LOTUS-DEMO-PERIKSA')->firstOrFail();
        $customer = User::where('email', 'demo.naya@example.com')->firstOrFail();
        $owner = User::where('role', 'owner')->firstOrFail();
        $this->assertCount(2, $invoice->groupedOrders);
        $this->assertEquals(2370, $payment->method_fee);
        $event->update(['image_path' => LotusArtwork::LEGACY_EVENT]);
        $this->get('/')->assertOk()->assertSee($event->name)
            ->assertSee(LotusArtwork::EVENT)->assertDontSee('storage/images/lotus-event.svg');

        $this->get(route('catalog.index', ['ready_location' => 'PO']))
            ->assertOk()->assertSee('CORTIS 2nd EP Album')->assertDontSee('Character Keyring');
        $this->get(route('catalog.index', ['type' => 'po']))
            ->assertOk()->assertSee('CORTIS 2nd EP Album')->assertDontSee('Character Keyring');

        $product = Product::where('slug', 'demo-japan-character-keyring')->firstOrFail();
        $this->get(route('catalog.index'))->assertOk()
            ->assertSee('images/lotus/keyrings.webp')->assertSee('images/lotus/acrylic-stand.webp');
        Storage::fake('public')->put('products/uploaded-keyring.webp', file_get_contents(public_path('images/lotus/keyrings.webp')));
        $product->update(['image_path' => 'products/uploaded-keyring.webp']);
        $this->get(route('catalog.show', $product))->assertOk()->assertSee('storage/products/uploaded-keyring.webp')
            ->assertSee('data-artwork-fallback', false);
        $product->update(['image_path' => 'products/missing-keyring.webp']);
        $this->get(route('catalog.show', $product))->assertOk()
            ->assertSee('images/lotus/keyrings.webp')->assertDontSee('storage/products/missing-keyring.webp');
        $this->get(route('lotus.event', $event))->assertOk()->assertSee($event->name);
        $this->get(route('lotus.proof'))->assertOk()->assertSee('Proof CO');
        $this->get(route('lotus.policy', 'terms'))->assertOk()->assertSee('Payment 2');
        $this->actingAs($customer)->withSession(['acting_as' => 'customer'])
            ->get(route('customer.invoices.show', $invoice))->assertOk()->assertSee('Checkout Shopee');
        $this->get(route('owner.lotus.content'))->assertForbidden();
        $this->actingAs($owner)->withSession(['acting_as' => 'owner'])
            ->get(route('owner.lotus.content'))->assertOk();
        $this->get(route('owner.lotus.payment-two'))->assertOk();
        $this->get(route('owner.payments.show', $payment))->assertOk();
        $this->get(route('owner.orders.show', $invoice->groupedOrders->first()))->assertOk();
        $this->get(route('owner.recap'))->assertOk()->assertDownload('STATUS BARANG JAJANAN LOTUS.xlsx');

        $this->assertTrue(User::where('role', 'owner')->where('active', true)->exists());
    }
}
