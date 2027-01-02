<?php

namespace Tests\Feature;

use App\Models\{Country, CustomerMerge, LotusEvent, Order, Product, Shipment, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LotusDecemberRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lists_active_ready_event_and_excludes_inactive_and_closed_events(): void
    {
        $country = $this->country();
        foreach ([
            ['Ready CN Event', true, true, 'ready'],
            ['Inactive Event', false, true, 'ready'],
            ['Inactive Product Event', true, false, 'ready'],
            ['Closed PO Event', true, true, 'po'],
        ] as [$name, $active, $productActive, $type]) {
            $event = LotusEvent::create(compact('name', 'active'));
            $product = Product::create([
                'name' => $name,
                'slug' => str($name)->slug()->toString(),
                'country_id' => $country->id,
                'lotus_event_id' => $event->id,
                'active' => $productActive,
                'type' => $type,
                'ready_location' => $type === 'ready' ? 'CN' : null,
            ]);
            if ($type === 'po') {
                $product->preorder()->create(['status' => 'closed', 'close_at' => now()->subDay()]);
            }
        }

        $this->get(route('home'))->assertOk()->assertSee('Ready CN Event')
            ->assertDontSee('Inactive Event')->assertDontSee('Inactive Product Event')->assertDontSee('Closed PO Event');
    }

    public function test_manual_tracking_edit_and_public_timeline_record_only_status_changes(): void
    {
        $this->actingAs($this->user('owner@test.local', 'owner'));
        $data = [
            'source_type' => 'po',
            'reference' => 'PO-LT-01',
            'item_details' => 'Album',
            'description_type' => 'Merch',
            'country_id' => $this->country()->id,
            'status' => 'ordered',
            'visible_publicly' => true,
        ];
        $this->post(route('owner.tracking.store'), $data)->assertSessionHasNoErrors();
        $shipment = Shipment::firstOrFail();
        $this->get(route('owner.tracking.index'))->assertSee(route('owner.tracking.edit', $shipment));
        $this->get(route('owner.tracking.edit', $shipment))->assertOk()->assertSee('Atur tracking');
        $this->patch(route('owner.tracking.update', $shipment), $data + ['tracking_number' => '1234'])
            ->assertRedirect(route('owner.tracking.index'));
        $data['status'] = 'arrived_wh';
        $this->patch(route('owner.tracking.update', $shipment), $data)->assertSessionHasNoErrors();
        $this->assertSame(['ordered', 'arrived_wh'], $shipment->statusHistories()->pluck('to_status')->all());
        $this->get(route('tracking.show', $shipment))->assertOk()->assertSeeInOrder(['Ordered', 'Arrived WH']);
        $data['visible_publicly'] = false;
        $this->patch(route('owner.tracking.update', $shipment), $data)->assertSessionHasNoErrors();
        $this->get(route('tracking.show', $shipment))->assertNotFound();
        $this->delete(route('owner.tracking.destroy', $shipment))->assertRedirect(route('owner.tracking.index'));
        $this->assertDatabaseCount('status_histories', 0);
    }

    public function test_undo_keeps_accounts_and_completion_moves_orders_only_after_deadline(): void
    {
        $owner = $this->user('owner@test.local', 'owner');
        $legacy = $this->user('customer@placeholder.local');
        $target = $this->user('customer@test.local');
        $order = Order::create([
            'customer_id' => $legacy->id,
            'source_type' => 'batch',
            'order_number' => 'LOTUS-TEST-01',
            'status' => 'ordered',
            'currency_code' => 'CNY',
        ]);
        $this->actingAs($owner);
        $this->post(route('owner.customers.merge', $legacy), ['target_email' => $target->email])->assertRedirect();
        $merge = CustomerMerge::firstOrFail();
        $this->post(route('owner.customer-merges.complete', $merge))->assertRedirect(route('owner.customer-merges.show', $merge));
        $this->assertSame($legacy->id, $order->fresh()->customer_id);
        $this->post(route('owner.customer-merges.cancel', $merge))->assertRedirect(route('owner.customers.show', $legacy));

        $this->travel(12)->seconds();
        $this->post(route('owner.customer-merges.complete', $merge))->assertRedirect();
        $this->assertSame($legacy->id, $order->fresh()->customer_id);

        $this->post(route('owner.customers.merge', $legacy), ['target_email' => $target->email])->assertRedirect();
        $next = CustomerMerge::firstOrFail();
        $this->assertNotSame($merge->id, $next->id);
        $this->travel(12)->seconds();
        $this->post(route('owner.customer-merges.cancel', $next))->assertSessionHas('info');
        $this->post(route('owner.customer-merges.complete', $next))->assertRedirect(route('owner.customers.show', $target));
        $this->assertSame($target->id, $order->fresh()->customer_id);
        $this->assertDatabaseMissing('users', ['id' => $legacy->id]);
        $this->post(route('owner.customer-merges.complete', $next))->assertRedirect(route('owner.customers.show', $target));
    }

    private function user(string $email, string $role = 'customer'): User
    {
        return User::create(['name' => $email, 'email' => $email, 'role' => $role, 'active' => true, 'email_verified_at' => now()]);
    }

    private function country(): Country
    {
        return Country::create(['code' => 'CN', 'name' => 'China', 'currency_code' => 'CNY', 'rate' => 2200, 'active' => true]);
    }
}
