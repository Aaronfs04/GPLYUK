<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventPhoto;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GalleryAndCmsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $volunteer;
    protected Event $event2026;
    protected Event $event2025;

    private function validPngUpload(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $volunteerRole = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);

        $this->admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->volunteer = User::factory()->create([
            'role_id' => $volunteerRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->event2026 = Event::create([
            'title' => 'Aksi Mangrove 2026',
            'slug' => 'aksi-mangrove-2026',
            'description' => 'Desc',
            'location' => 'PIK',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::create(2026, 6, 15, 8, 0, 0, 'Asia/Jakarta'),
            'end_at' => Carbon::create(2026, 6, 15, 12, 0, 0, 'Asia/Jakarta'),
            'quota' => 50,
            'status' => 'completed',
            'created_by_id' => $this->admin->id,
        ]);

        $this->event2025 = Event::create([
            'title' => 'Bersih Pesisir 2025',
            'slug' => 'bersih-pesisir-2025',
            'description' => 'Desc',
            'location' => 'Ancol',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::create(2025, 8, 10, 8, 0, 0, 'Asia/Jakarta'),
            'end_at' => Carbon::create(2025, 8, 10, 12, 0, 0, 'Asia/Jakarta'),
            'quota' => 40,
            'status' => 'completed',
            'created_by_id' => $this->admin->id,
        ]);
    }

    public function test_guest_can_view_public_gallery_grouped_by_year_desc(): void
    {
        EventPhoto::create([
            'event_id' => $this->event2025->id,
            'image_url' => '/storage/galleries/a.webp',
            'caption' => 'Foto 2025',
            'sort_order' => 1,
        ]);

        EventPhoto::create([
            'event_id' => $this->event2026->id,
            'image_url' => '/storage/galleries/b.webp',
            'caption' => 'Foto 2026',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('gallery.index'));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Gallery')
            ->has('galleries', 2)
            ->where('galleries.0.year', 2026)
            ->where('galleries.0.events.0.title', 'Aksi Mangrove 2026')
            ->where('galleries.1.year', 2025)
        );
    }

    public function test_non_admin_gets_stealth_404_on_gallery_cms(): void
    {
        $this->get(route('admin.galleries.index'))->assertStatus(404);
        $this->actingAs($this->volunteer)->get(route('admin.galleries.index'))->assertStatus(404);
        $this->actingAs($this->volunteer)->post(route('admin.galleries.store'), [])->assertStatus(404);
    }

    public function test_admin_can_multi_upload_gallery_photos_and_convert_to_webp_when_gd_enabled(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin)->post(route('admin.galleries.store'), [
            'event_id' => $this->event2026->id,
            'images' => [
                $this->validPngUpload('satu.png'),
                $this->validPngUpload('dua.png'),
            ],
            'captions' => ['Sesi Pembukaan', 'Penanaman Bibit'],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $photos = EventPhoto::where('event_id', $this->event2026->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $photos);
        $this->assertSame('Sesi Pembukaan', $photos[0]->caption);
        $this->assertSame('Penanaman Bibit', $photos[1]->caption);
        $this->assertSame(1, $photos[0]->sort_order);
        $this->assertSame(2, $photos[1]->sort_order);

        foreach ($photos as $photo) {
            $this->assertStringContainsString('/galleries/', $photo->image_url);
            if (function_exists('imagewebp')) {
                $this->assertStringEndsWith('.webp', $photo->image_url);
            }
        }
    }

    public function test_admin_gallery_upload_rejects_disallowed_mime_and_oversize_file(): void
    {
        Storage::fake('public');

        $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $resBad = $this->actingAs($this->admin)->post(route('admin.galleries.store'), [
            'event_id' => $this->event2026->id,
            'images' => [$badFile],
        ]);
        $resBad->assertSessionHasErrors('images.0');

        $bigFile = UploadedFile::fake()->create('big.png', 4096, 'image/png');
        $resBig = $this->actingAs($this->admin)->post(route('admin.galleries.store'), [
            'event_id' => $this->event2026->id,
            'images' => [$bigFile],
        ]);
        $resBig->assertSessionHasErrors('images.0');
    }

    public function test_admin_can_update_caption_sort_order_and_delete_photo(): void
    {
        Storage::fake('public');
        $disk = config('filesystems.default_public_disk', 'public');
        $path = $this->validPngUpload('keep.png')->storeAs('galleries', 'keep.png', $disk);

        $photo = EventPhoto::create([
            'event_id' => $this->event2026->id,
            'image_url' => Storage::disk($disk)->url($path),
            'caption' => 'Caption Lama',
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)->put(route('admin.galleries.update', $photo->id), [
            'caption' => 'Caption Baru',
            'sort_order' => 5,
        ])->assertRedirect();

        $this->assertDatabaseHas('event_photos', [
            'id' => $photo->id,
            'caption' => 'Caption Baru',
            'sort_order' => 5,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.galleries.destroy', $photo->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('event_photos', ['id' => $photo->id]);
        Storage::disk($disk)->assertMissing('galleries/keep.png');
    }
}
