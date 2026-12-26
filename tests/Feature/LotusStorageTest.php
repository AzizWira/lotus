<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LotusStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};
use Tests\TestCase;

class LotusStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_large_upload_is_rejected_and_owner_sees_low_space_alert(): void
    {
        $this->partialMock(LotusStorage::class)->shouldReceive('usage')->andReturn([
            'used' => 997_000_000, 'remaining' => 3_000_000, 'categories' => ['Foto produk' => 997_000_000],
        ]);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()
            ->assertSee('Analisis')->assertSee('3,00 MB')->assertSee('data-storage-warning', false);

        $this->post(route('owner.lotus.settings'), [
            'qris' => UploadedFile::fake()->image('qris.png')->size(4096),
        ])->assertSessionHasErrors('storage');
        $this->assertDatabaseMissing('lotus_settings', ['key' => 'qris_image']);
    }

    public function test_qris_is_converted_to_webp_and_removed_from_disk_and_settings(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'owner']);
        $settings = ['terms' => 'Syarat pesanan', 'refund' => 'Ketentuan refund', 'faq' => 'Pertanyaan umum'];
        $this->actingAs($owner)->post(route('owner.lotus.settings'), $settings + [
            'qris' => UploadedFile::fake()->image('qris.png'),
        ])->assertSessionHasNoErrors();

        $path = DB::table('lotus_settings')->where('key', 'qris_image')->value('value');
        $this->assertStringEndsWith('.webp', $path);
        $this->assertSame('image/webp', getimagesize(Storage::disk('public')->path($path))['mime']);

        $this->post(route('owner.lotus.settings'), $settings + ['remove_qris' => 1])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('lotus_settings', ['key' => 'qris_image']);
    }
}
