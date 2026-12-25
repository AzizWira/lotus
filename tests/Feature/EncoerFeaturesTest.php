<?php
namespace Tests\Feature;

use App\Jobs\{RefreshBatchRecap, SendWebPush};
use App\Models\{AdminContact, Batch, Country, Invoice, Order, OrderItem, PushSubscription, Testimonial, User};
use App\Services\BatchRecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class EncoerFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    private function member(string $role = 'customer'): User
    {
        return User::create(['name'=>'Test Member','email'=>uniqid().'@encoer.test','password'=>'TestPass2026!','role'=>$role,'active'=>true,'email_verified_at'=>now()]);
    }

    private function order(User $user, string $status = 'completed'): Order
    {
        return Order::create(['customer_id'=>$user->id,'order_number'=>uniqid('ORD-'),'source_type'=>'batch','status'=>$status,'currency_code'=>'KRW','rate_snapshot'=>12]);
    }

    public function test_public_pages_and_pwa_assets_are_available(): void
    {
        AdminContact::create(['name'=>'Tim Korea','specialty'=>'Korea Selatan','active'=>true]);
        foreach (['/','/team','/testimonials'] as $url) $this->get($url)->assertOk()->assertSee('Jajanan Lotus');
        $this->get('/team')->assertSee('Tim Korea');
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('images/app-192.png'));
    }

    public function test_only_completed_own_orders_can_receive_a_testimonial_and_owner_moderates_it(): void
    {
        $customer = $this->member(); $other = $this->member(); $owner = $this->member('owner');
        $foreign = $this->order($other); $pending = $this->order($customer,'ordered'); $done = $this->order($customer);
        foreach ([$foreign,$pending] as $invalid) $this->actingAs($customer)->post('/testimonials',['order_id'=>$invalid->id,'body'=>'Paket sudah sampai dengan aman.'])->assertSessionHasErrors('order_id');
        $this->actingAs($customer)->post('/testimonials',['order_id'=>$done->id,'body'=>'Paket sudah sampai dengan aman.'])->assertRedirect();
        $review = Testimonial::firstOrFail(); $this->assertFalse((bool)$review->approved);
        $this->actingAs($other)->get('/testimonials')->assertDontSee('Paket sudah sampai dengan aman.');
        $this->actingAs($customer)->post('/owner/testimonials/'.$review->id,['approved'=>1])->assertForbidden();
        $this->actingAs($owner)->post('/owner/testimonials/'.$review->id,['approved'=>1])->assertRedirect();
        $this->get('/testimonials')->assertSee('Paket sudah sampai dengan aman.');
    }

    public function test_staff_permissions_are_enforced_at_routes(): void
    {
        $staff=$this->member();$staff->update(['admin_enabled'=>true,'staff_permissions'=>['tracking']]);
        $this->actingAs($staff)->withSession(['acting_as'=>'admin'])->get('/owner/batches')->assertForbidden();
        $this->get('/owner/tracking')->assertOk();
        $this->get('/owner/recap')->assertForbidden();
        $this->get('/owner/community')->assertForbidden();
        $owner=$this->member('owner');
        $this->actingAs($owner)->get('/owner/community')->assertOk()->assertSee('Hak akses staff');
        $this->actingAs($owner)->post('/owner/permissions/'.$staff->id,['permissions'=>['batches']])->assertRedirect();
        $this->assertSame(['batches'],$staff->fresh()->staff_permissions);
    }

    public function test_recap_adds_sheet_for_empty_new_batch_and_keeps_values_numeric_and_text_safe(): void
    {
        $country=Country::create(['code'=>'KR','name'=>'Korea','currency_code'=>'KRW','rate'=>12,'active'=>true]);
        $a=Batch::create(['country_id'=>$country->id,'code'=>'KR-001','name'=>'Batch Korea','status'=>'ordered']);
        $user=$this->member();$o=$this->order($user);$o->update(['batch_id'=>$a->id]);
        OrderItem::create(['order_id'=>$o->id,'item_name'=>'=HYPERLINK("bad")','qty'=>2,'unit_price_idr'=>50000,'subtotal_idr'=>100000]);
        Invoice::create(['customer_id'=>$user->id,'order_id'=>$o->id,'invoice_number'=>'INV-TEST','type'=>'full','amount'=>100000,'paid_amount'=>40000,'penalty_amount'=>0,'status'=>'partial']);
        Invoice::create(['customer_id'=>$user->id,'order_id'=>$o->id,'invoice_number'=>'INV-CANCEL','type'=>'full','amount'=>500000,'paid_amount'=>0,'penalty_amount'=>0,'status'=>'cancelled']);
        $service=new BatchRecapService();$book=IOFactory::load($service->generate());
        $this->assertSame(1,$book->getSheetCount());$s=$book->getSheet(0);
        $this->assertSame(100000,$s->getCell('D5')->getValue());$this->assertSame(60000,$s->getCell('J5')->getValue());
        $this->assertSame('s',$s->getCell('C5')->getDataType());$this->assertEquals(60000,$s->getCell('J6')->getCalculatedValue());
        Batch::create(['country_id'=>$country->id,'code'=>'KR-002','name'=>'New empty batch','status'=>'ordered']);
        $book=IOFactory::load($service->generate());$this->assertSame(2,$book->getSheetCount());
        Queue::assertPushed(RefreshBatchRecap::class);
        $this->actingAs($user)->get('/owner/recap')->assertForbidden();
    }

    public function test_push_subscription_validation_and_notifications_are_private(): void
    {
        $a=$this->member();$b=$this->member();
        $a->notifications()->create(['id'=>(string)\Illuminate\Support\Str::uuid(),'type'=>'test','data'=>['title'=>'Private order A']]);
        $this->actingAs($b)->get('/notifications')->assertOk()->assertDontSee('Private order A');
        $this->actingAs($a)->get('/notifications')->assertSee('Private order A');
        $this->postJson('/push-subscriptions',['endpoint'=>'https://127.0.0.1/private','keys'=>['p256dh'=>'test','auth'=>'test']])->assertUnprocessable();
        $data=['endpoint'=>'https://fcm.googleapis.com/fcm/send/test-endpoint','keys'=>['p256dh'=>'test','auth'=>'test']];
        $this->postJson('/push-subscriptions',$data)->assertOk();$this->assertSame(1,PushSubscription::count());
        $endpoint = ['endpoint' => $data['endpoint']];
        $this->postJson(route('push.status'), $endpoint)->assertOk()->assertExactJson(['active' => true]);
        $this->actingAs($b)->postJson(route('push.status'), $endpoint)->assertOk()->assertExactJson(['active' => false]);
        $this->actingAs($a);
        $this->deleteJson('/push-subscriptions',['endpoint'=>$data['endpoint']])->assertOk();$this->assertSame(0,PushSubscription::count());
        $this->postJson(route('push.status'), $endpoint)->assertOk()->assertExactJson(['active' => false]);
        $this->post('/notifications/read')->assertRedirect();$this->assertSame(0,$a->unreadNotifications()->count());
    }

    public function test_database_notifications_dispatch_background_push(): void
    {
        $u=$this->member();$o=$this->order($u);
        $notification=new \App\Notifications\OrderStatusChangedNotification($o,'arrived_indo');
        event(new \Illuminate\Notifications\Events\NotificationSent($u,$notification,'database'));
        Queue::assertPushed(SendWebPush::class,fn($job)=>$job->userId===$u->id && $job->data['status']==='arrived_indo');
    }
}
