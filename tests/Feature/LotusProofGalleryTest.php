<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LotusProofGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_publish_multiple_photos_with_their_own_captions(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->post(route('owner.lotus.proof.bulk'), [
            'stage' => 'cn',
            'images' => [UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.png')],
            'captions' => ['Kiriman pertama', 'Kiriman kedua'],
            'published' => '1',
        ])->assertRedirect(route('owner.lotus.content').'#galeri-proof');

        $proofs = DB::table('lotus_proofs')->orderBy('id')->get();
        $this->assertSame(['Kiriman pertama', 'Kiriman kedua'], $proofs->pluck('caption')->all());
        $this->assertNotSame($proofs[0]->image_path, $proofs[1]->image_path);
        Storage::disk('public')->assertExists($proofs->pluck('image_path')->all());

        $this->get(route('owner.lotus.content'))->assertOk()
            ->assertSee('data-proof-gallery-captions', false)
            ->assertSee('name="images[]"', false)
            ->assertSee(' multiple', false)
            ->assertSee(Storage::disk('public')->url($proofs[0]->image_path))
            ->assertSee(Storage::disk('public')->url($proofs[1]->image_path));

        $this->get(route('lotus.proof', ['stage' => 'cn']))->assertOk()
            ->assertSee('Kiriman pertama')->assertSee('Kiriman kedua');
        $this->get(route('lotus.proof', ['stage' => 'ina']))->assertOk()
            ->assertDontSee('Kiriman pertama');
    }

    public function test_mismatched_captions_do_not_leave_any_photos_or_records(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->post(route('owner.lotus.proof.bulk'), [
            'stage' => 'co',
            'images' => [UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.jpg')],
            'captions' => ['Satu keterangan'],
        ])->assertSessionHasErrors('captions');

        $this->assertDatabaseCount('lotus_proofs', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('lotus-proofs'));
    }
}
