<?php

namespace Tests\Feature;

use App\Jobs\SendWebPush;
use App\Models\{PushSubscription, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PwaInstallAndPushTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config(['webpush.public_key'=>'public-test-key','webpush.private_key'=>'private-test-key']);
    }

    private function user(): User
    {
        return User::factory()->create(['role'=>'customer','active'=>true,'email_verified_at'=>now()]);
    }

    private function device(User $user): void
    {
        $endpoint='https://fcm.googleapis.com/fcm/send/'.uniqid();
        PushSubscription::create(['user_id'=>$user->id,'endpoint_hash'=>hash('sha256',$endpoint),'subscription'=>['endpoint'=>$endpoint,'keys'=>['auth'=>'test','p256dh'=>'test']]]);
    }

    public function test_installation_entry_points_are_available_without_logging_in(): void
    {
        $this->get('/')->assertOk()->assertSee('data-install-banner',false)->assertSee('id="install-dialog"',false)->assertSee('Pasang aplikasi');
        $this->actingAs($this->user())->get('/notifications')->assertOk()->assertSee('Kirim notifikasi percobaan')->assertSee('data-test-push',false);
    }

    public function test_push_test_requires_a_device_of_the_authenticated_account(): void
    {
        $this->postJson('/push-test')->assertUnauthorized();
        $this->device($this->user());
        $this->actingAs($this->user())->postJson('/push-test')->assertUnprocessable()->assertJsonFragment(['message'=>'Aktifkan notifikasi pada perangkatmu terlebih dahulu.']);
        Queue::assertNotPushed(SendWebPush::class);
    }

    public function test_push_test_queues_only_for_the_current_user_and_is_rate_limited(): void
    {
        $user=$this->user();$this->device($user);$this->device($this->user());
        $this->actingAs($user)->postJson('/push-test')->assertOk()->assertJsonPath('message',fn($message)=>str_contains($message,'antrean pengiriman'));
        Queue::assertPushed(SendWebPush::class,fn($job)=>$job->userId===$user->id && $job->data['title']==='Kabar dari Jajanan Lotus');
        $this->postJson('/push-test')->assertOk();
        $this->postJson('/push-test')->assertOk();
        $this->postJson('/push-test')->assertStatus(429);
        Queue::assertPushed(SendWebPush::class,3);
    }

    public function test_missing_push_configuration_is_reported_without_queueing(): void
    {
        $user=$this->user();$this->device($user);config(['webpush.private_key'=>null]);
        $this->actingAs($user)->postJson('/push-test')->assertUnprocessable();
        Queue::assertNotPushed(SendWebPush::class);
    }
}
