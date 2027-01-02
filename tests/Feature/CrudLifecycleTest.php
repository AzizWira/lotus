<?php

namespace Tests\Feature;

use App\Models\{AdminContact, BankAccount, Batch, Country, GoGroup, Invoice, Order, OrderItem, Payment, Product, Shipment, ShippingOption, StatusDefinition, Testimonial, User, Warehouse};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CrudLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    private function user(string $role = 'owner'): User
    {
        return User::factory()->create(['role' => $role, 'active' => true, 'email_verified_at' => now()]);
    }

    private function country(string $code = 'KR'): Country
    {
        return Country::create(['code'=>$code, 'name'=>$code, 'currency_code'=>$code.'W', 'currency_symbol'=>'$', 'rate'=>12, 'admin_fee_idr'=>1000, 'active'=>true]);
    }

    private function order(User $user): Order
    {
        return Order::create(['customer_id'=>$user->id, 'order_number'=>uniqid('ORD-'), 'source_type'=>'batch', 'status'=>'completed', 'currency_code'=>'KRW', 'rate_snapshot'=>12]);
    }

    public function test_owner_can_create_edit_hide_delete_and_restore_contact_through_visible_controls(): void
    {
        $this->actingAs($this->user());
        $payload = ['name'=>'Admin CRUD', 'specialty'=>'Korea', 'bio'=>'Kontak test', 'contact_url'=>'https://wa.me/620000', 'active'=>1];
        $this->post(route('owner.contacts'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $contact = AdminContact::firstOrFail();
        $this->get('/team')->assertSee('Admin CRUD')->assertSee('https://wa.me/620000');
        $this->get('/owner/community')->assertOk()->assertSee(route('owner.contacts.destroy', $contact), false)->assertSee('Hapus kontak');

        unset($payload['active']);
        $payload['name']='Admin Updated';
        $this->post(route('owner.contacts', $contact), $payload)->assertSessionHasNoErrors();
        $this->assertFalse($contact->fresh()->active);
        $this->get('/team')->assertDontSee('Admin Updated');
        $this->post(route('owner.contacts', $contact), $payload+['active'=>1])->assertSessionHasNoErrors();

        $this->delete(route('owner.contacts.destroy', $contact))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSoftDeleted($contact);
        $this->get('/team')->assertDontSee('Admin Updated');
        $this->get('/owner/community')->assertDontSee('Admin Updated');
        $this->get('/owner/community?archived=1')->assertSee('Admin Updated')->assertSee('Pulihkan kontak');
        $this->post(route('owner.contacts', $contact), $payload)->assertNotFound();
        $this->post(route('owner.contacts.restore', $contact))->assertRedirect();
        $this->assertNotSoftDeleted($contact);
        $this->get('/team')->assertSee('Admin Updated');
    }

    public function test_customer_and_staff_cannot_mutate_contacts_or_owner_testimonials(): void
    {
        $contact=AdminContact::create(['name'=>'Protected', 'specialty'=>'Korea']);
        $customer=$this->user('customer');
        $review=Testimonial::create(['user_id'=>$customer->id, 'order_id'=>$this->order($customer)->id, 'body'=>'Protected original review']);
        $staff=$this->user('customer');$staff->update(['admin_enabled'=>true,'staff_permissions'=>['tracking']]);
        foreach ([$customer,$staff] as $user) {
            $this->actingAs($user)->withSession(['acting_as'=>$user->admin_enabled?'admin':'customer']);
            $this->post(route('owner.contacts'),['name'=>'Intruder','specialty'=>'Korea'])->assertForbidden();
            $this->post(route('owner.contacts',$contact),['name'=>'Intruder','specialty'=>'Korea'])->assertForbidden();
            $this->delete(route('owner.contacts.destroy',$contact))->assertForbidden();
            $this->delete(route('owner.testimonials.destroy',$review))->assertForbidden();
        }
        $this->assertDatabaseHas('admin_contacts',['id'=>$contact->id,'name'=>'Protected','deleted_at'=>null]);
    }

    public function test_contact_validation_preserves_only_the_submitted_form_values(): void
    {
        $this->actingAs($this->user());
        $contact=AdminContact::create(['name'=>'Original Admin','specialty'=>'Korea']);
        $this->from('/owner/community')->post(route('owner.contacts',$contact),[
            '_contact_form'=>(string)$contact->id,'name'=>'Unsaved new name','specialty'=>'Korea','contact_url'=>'javascript:alert(1)',
        ])->assertSessionHasErrors('contact_url');
        $this->get('/owner/community')->assertOk()->assertSee('Unsaved new name');
        $this->assertSame('Original Admin',$contact->fresh()->name);
    }

    public function test_testimonial_edit_delete_resubmit_and_owner_restore_keep_moderation_and_ownership(): void
    {
        $customer=$this->user('customer');$other=$this->user('customer');$owner=$this->user();$order=$this->order($customer);
        $this->actingAs($customer)->post('/testimonials',['order_id'=>$order->id,'body'=>'Pesanan sudah diterima dengan baik.'])->assertSessionHasNoErrors();
        $review=Testimonial::firstOrFail();
        $this->actingAs($owner)->post(route('owner.testimonials',$review),['approved'=>1])->assertSessionHasNoErrors();
        $this->actingAs($other)->put(route('testimonials.update',$review),['body'=>'Cerita milik orang lain yang diganti.'])->assertForbidden();
        $this->delete(route('testimonials.destroy',$review))->assertForbidden();
        $this->actingAs($customer)->get('/testimonials')->assertSee('Simpan perubahan testimoni')->assertSee('Hapus testimoni saya');
        $this->put(route('testimonials.update',$review),['body'=>'Cerita terbaru dari pembeli yang sama.'])->assertSessionHasNoErrors();
        $this->assertFalse($review->fresh()->approved);
        $this->actingAs($other)->get('/testimonials')->assertDontSee('Cerita terbaru dari pembeli yang sama.');
        $this->actingAs($customer)->delete(route('testimonials.destroy',$review))->assertRedirect();
        $this->assertSoftDeleted($review);
        $this->post('/testimonials',['order_id'=>$order->id,'body'=>'Cerita baru setelah testimoni dihapus.'])->assertSessionHasNoErrors();
        $this->assertSame(1,Testimonial::withTrashed()->count());
        $this->assertNotSoftDeleted($review);
        $this->actingAs($owner)->delete(route('owner.testimonials.destroy',$review))->assertRedirect();
        $this->post(route('owner.testimonials.restore',$review))->assertSessionHasNoErrors();
        $this->assertFalse($review->fresh()->approved);
        $this->post(route('owner.testimonials',$review),['approved'=>1])->assertSessionHasNoErrors();
        $this->actingAs($other)->get('/testimonials')->assertSee('Cerita baru setelah testimoni dihapus.');
    }

    public function test_staff_tracking_crud_has_visible_actions_and_respects_unchecked_public_checkbox(): void
    {
        $staff=$this->user('customer');$staff->update(['admin_enabled'=>true,'staff_permissions'=>['tracking']]);
        $kr=$this->country();$jp=$this->country('JP');
        $this->actingAs($staff)->withSession(['acting_as'=>'admin']);
        $data=['source_type'=>'po','reference'=>'PO-STAFF-1','item_details'=>'Album staff','description_type'=>'PO Album','country_id'=>$kr->id,'status'=>'ordered'];
        $this->post('/owner/tracking',$data)->assertSessionHasNoErrors();
        $shipment=Shipment::firstOrFail();$this->assertFalse((bool)$shipment->visible_publicly);
        $this->get('/tracking')->assertDontSee('PO-STAFF-1');
        $this->get('/owner/tracking')->assertOk()->assertSee(route('owner.tracking.edit',$shipment),false);
        $this->get(route('owner.tracking.edit',$shipment))->assertOk()
            ->assertSee(route('owner.tracking.update',$shipment),false)->assertSee('Hapus tracking');
        $data['reference']='PO-STAFF-EDIT';$data['country_id']=$jp->id;$data['visible_publicly']=1;
        $this->patch(route('owner.tracking.update',$shipment),$data)->assertSessionHasNoErrors();
        $this->assertSame($jp->id,$shipment->fresh()->country_id);
        $this->get('/tracking')->assertSee('PO-STAFF-EDIT');
        $this->delete(route('owner.tracking.destroy',$shipment))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('shipments',['id'=>$shipment->id]);
        $staff->update(['staff_permissions'=>[]]);
        $this->post('/owner/tracking',$data)->assertForbidden();
    }

    public function test_country_codes_are_normalized_before_unique_validation(): void
    {
        $country=$this->country();$this->actingAs($this->user());
        $data=['code'=>' kr ','name'=>'Duplicate','currency_code'=>'krw','currency_symbol'=>'$','rate'=>12,'admin_fee_idr'=>0];
        $this->post(route('owner.master.country'),$data)->assertSessionHasErrors('code');
        $this->assertSame(1,Country::count());
        $this->post(route('owner.master.country',$country),$data)->assertSessionHasNoErrors();
        $this->assertSame('KR',$country->fresh()->code);
    }

    public function test_in_use_warehouse_country_and_historical_bank_identity_cannot_be_rewritten(): void
    {
        $owner=$this->user();$customer=$this->user('customer');$kr=$this->country();$jp=$this->country('JP');$this->actingAs($owner);
        $wh=Warehouse::create(['country_id'=>$kr->id,'code'=>'KR-WH','name'=>'Original WH','active'=>true]);
        Batch::create(['country_id'=>$kr->id,'warehouse_id'=>$wh->id,'code'=>'KR-B1','name'=>'Used batch','status'=>'ordered']);
        $this->post(route('owner.master.warehouse',$wh),['country_id'=>$jp->id,'code'=>'KR-WH','name'=>'New WH'])->assertSessionHasErrors('country_id');
        $this->assertSame($kr->id,$wh->fresh()->country_id);
        $bank=BankAccount::create(['bank_name'=>'Original Bank','account_number'=>'1234','account_name'=>'Owner','active'=>true]);
        $payment=Payment::create(['customer_id'=>$customer->id,'bank_account_id'=>$bank->id,'payment_number'=>'PAY-HISTORY','amount'=>1000,'status'=>'approved']);$payment->delete();
        $this->post(route('owner.master.bank',$bank),['bank_name'=>'New Bank','account_number'=>'9999','account_name'=>'Other'])->assertSessionHasErrors('bank_name');
        $this->delete(route('owner.master.bank.destroy',$bank))->assertSessionHasErrors('delete');
        $this->post(route('owner.master.bank',$bank),['bank_name'=>'Original Bank','account_number'=>'1234','account_name'=>'Owner','instructions'=>'Catatan baru'])->assertSessionHasNoErrors();
        $this->assertSame('Catatan baru',$bank->fresh()->instructions);
    }

    public function test_unused_master_records_support_create_update_and_delete(): void
    {
        $this->actingAs($this->user());$country=$this->country();
        $cases=[
            ['shipping',ShippingOption::class,['country_id'=>$country->id,'label'=>'Temporary shipping','amount_foreign'=>12],['label'=>'Updated shipping']],
            ['warehouse',Warehouse::class,['country_id'=>$country->id,'code'=>'WH-UNUSED','name'=>'Temporary WH'],['name'=>'Updated WH']],
            ['go',GoGroup::class,['name'=>'Temporary GO'],['name'=>'Updated GO']],
            ['bank',BankAccount::class,['bank_name'=>'Temp Bank','account_number'=>'4321','account_name'=>'Owner'],['account_name'=>'Updated Owner']],
            ['status',StatusDefinition::class,['code'=>'crud_custom','label'=>'Temporary status','color'=>'#aabbcc','sort_order'=>99,'active'=>1],['label'=>'Updated status']],
        ];
        foreach($cases as [$route,$model,$data,$changes]){
            $this->post(route('owner.master.'.$route),$data)->assertSessionHasNoErrors();
            $record=$model::latest('id')->firstOrFail();
            $this->post(route('owner.master.'.$route,$record),array_replace($data,$changes))->assertSessionHasNoErrors();
            foreach($changes as $field=>$value)$this->assertSame($value,$record->fresh()->$field);
            $this->delete(route('owner.master.'.$route.'.destroy',$record))->assertSessionHasNoErrors();
            $this->assertNull($model::find($record->id));
        }
        $this->delete(route('owner.master.country.destroy',$country))->assertSessionHasNoErrors();
        $this->assertNull($country->fresh());
    }

    public function test_product_and_variant_lifecycle_requires_real_stock_and_keeps_order_history(): void
    {
        $this->actingAs($this->user());$country=$this->country();
        $data=['name'=>'CRUD Ready Album','country_id'=>$country->id,'type'=>'ready','payment_type'=>'full','active'=>1];
        $this->post(route('owner.products.store'),$data)->assertSessionHasNoErrors();
        $product=Product::firstOrFail();
        $variant=['name'=>'Version A','price_idr'=>100000,'stock'=>null];
        $this->post(route('owner.products.variant',$product),$variant)->assertSessionHasErrors('stock');
        $this->post(route('owner.products.variant',$product),array_replace($variant,['stock'=>0]))->assertSessionHasNoErrors();
        $v=$product->variants()->firstOrFail();
        $this->put(route('owner.products.variant.update',[$product,$v]),array_replace($variant,['stock'=>5]))->assertSessionHasNoErrors();
        $this->assertEquals(5,$v->fresh()->stock);
        $this->put(route('owner.products.update',$product),array_replace($data,['name'=>'Renamed Album']))->assertSessionHasNoErrors();
        $order=$this->order($this->user('customer'));
        $item=OrderItem::create(['order_id'=>$order->id,'product_id'=>$product->id,'product_variant_id'=>$v->id,'item_name'=>'Original Album Name','qty'=>1,'unit_price_idr'=>100000,'subtotal_idr'=>100000]);
        $this->delete(route('owner.products.variant.destroy',[$product,$v]))->assertSessionHasErrors('delete');
        $this->delete(route('owner.products.destroy',$product))->assertSessionHasErrors('delete');
        $this->put(route('owner.products.update',$product),array_replace($data,['type'=>'po','open_at'=>now()->toDateTimeString(),'close_at'=>now()->addDay()->toDateTimeString()]))->assertSessionHasErrors('type');
        $this->assertSame('ready',$product->fresh()->type);
        $item->delete();
        $this->delete(route('owner.products.variant.destroy',[$product,$v]))->assertSessionHasNoErrors();
        $this->delete(route('owner.products.destroy',$product))->assertSessionHasNoErrors();
        $this->assertNull($product->fresh());
    }

    public function test_invoice_update_and_cancellation_preserve_paid_records(): void
    {
        $owner=$this->user();$customer=$this->user('customer');$order=$this->order($customer);$this->actingAs($owner);
        $data=['customer_id'=>$customer->id,'order_id'=>$order->id,'type'=>'full','amount'=>50000];
        $this->post(route('owner.invoices.store'),$data)->assertSessionHasNoErrors();
        $invoice=Invoice::firstOrFail();
        $this->put(route('owner.invoices.update',$invoice),array_replace($data,['amount'=>60000]))->assertSessionHasNoErrors();
        $this->assertSame(60000,$invoice->fresh()->amount);
        $this->delete(route('owner.invoices.destroy',$invoice))->assertSessionHasNoErrors();
        $this->assertSame('cancelled',$invoice->fresh()->status);
        $this->actingAs($customer)->get(route('customer.invoices.index'))->assertDontSee($invoice->invoice_number);
        $paid=Invoice::create(['customer_id'=>$customer->id,'order_id'=>$order->id,'invoice_number'=>'INV-PAID-CRUD','type'=>'full','amount'=>50000,'paid_amount'=>50000,'status'=>'paid']);
        $this->actingAs($owner)->put(route('owner.invoices.update',$paid),$data)->assertSessionHasErrors('invoice');
        $this->delete(route('owner.invoices.destroy',$paid))->assertSessionHasErrors('invoice');
        $this->assertSame('paid',$paid->fresh()->status);
    }

    public function test_empty_batch_can_be_created_edited_and_deleted_with_its_automatic_tracking(): void
    {
        $this->actingAs($this->user());$country=$this->country();
        $data=['country_id'=>$country->id,'name'=>'CRUD Batch'];
        $this->post(route('owner.batches.store'),$data)->assertSessionHasNoErrors();
        $batch=Batch::firstOrFail();$shipment=$batch->shipment()->firstOrFail();
        $this->put(route('owner.batches.update',$batch),$data+['tracking_number'=>'TRACK-NEW'])->assertSessionHasNoErrors();
        $this->assertSame('TRACK-NEW',$batch->fresh()->tracking_number);
        $this->delete(route('owner.batches.destroy',$batch))->assertSessionHasNoErrors();
        $this->assertNull($batch->fresh());$this->assertNull($shipment->fresh());
    }
}
