<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventPhoto;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('public');
        config(['inertia.testing.ensure_pages_exist' => false]);
        $this->withoutVite();
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function createEvent(User $creator, string $title, int $year): Event
    {
        return Event::create([
            'title' => $title,
            'slug' => str($title)->slug().'-'.$year,
            'description' => 'Dokumentasi kegiatan',
            'location' => 'Jakarta',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => "{$year}-06-15 09:00:00",
            'end_at' => "{$year}-06-15 15:00:00",
            'quota' => 50,
            'price' => 0,
            'banner_url' => 'banners/default.jpg',
            'status' => 'completed',
            'created_by_id' => $creator->id,
        ]);
    }

    public function test_admin_can_upload_multiple_gallery_photos_and_non_admin_is_blocked(): void
    {
        $admin = $this->createUserWithRole('admin');
        $volunteer = $this->createUserWithRole('volunteer');
        $event = $this->createEvent($admin, 'Aksi Bersih Pantai', 2026);

        $this->actingAs($volunteer)
            ->post(route('admin.galleries.store'), [
                'event_id' => $event->id,
                'images' => [UploadedFile::fake()->image('satu.jpg')],
            ])
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->post(route('admin.galleries.store'), [
                'event_id' => $event->id,
                'images' => [
                    UploadedFile::fake()->image('satu.jpg')->size(500),
                    UploadedFile::fake()->image('dua.png')->size(700),
                ],
                'captions' => ['Pembukaan', 'Penutupan'],
                'sort_orders' => [2, 1],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $photos = EventPhoto::where('event_id', $event->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $photos);
        $this->assertSame('Penutupan', $photos[0]->caption);
        $this->assertSame(1, $photos[0]->sort_order);
        $this->assertStringContainsString('galleries/', $photos[0]->image_url);
        Storage::disk('public')->assertExists(str_replace(Storage::disk('public')->url(''), '', $photos[0]->image_url));
        Storage::disk('public')->assertExists(str_replace(Storage::disk('public')->url(''), '', $photos[1]->image_url));
    }

    public function test_admin_can_update_and_delete_gallery_photo(): void
    {
        $admin = $this->createUserWithRole('admin');
        $event = $this->createEvent($admin, 'Tanam Mangrove', 2025);
        $path = Storage::disk('public')->putFileAs('galleries', UploadedFile::fake()->image('old.jpg'), 'old.jpg');

        $photo = EventPhoto::create([
            'event_id' => $event->id,
            'image_url' => Storage::disk('public')->url($path),
            'caption' => 'Lama',
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.galleries.update', $photo), [
                'caption' => 'Baru',
                'sort_order' => 5,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('event_photos', [
            'id' => $photo->id,
            'caption' => 'Baru',
            'sort_order' => 5,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.galleries.destroy', $photo))
            ->assertRedirect();

        $this->assertDatabaseMissing('event_photos', ['id' => $photo->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_public_gallery_groups_events_by_year_desc_and_title_with_pagination(): void
    {
        $admin = $this->createUserWithRole('admin');
        $event2024 = $this->createEvent($admin, 'Bakti Sosial', 2024);
        $event2026B = $this->createEvent($admin, 'Ziarah Alam', 2026);
        $event2026A = $this->createEvent($admin, 'Aksi Hijau', 2026);
        $emptyEvent = $this->createEvent($admin, 'Event Tanpa Foto', 2026);

        EventPhoto::create(['event_id' => $event2024->id, 'image_url' => 'galleries/1.jpg', 'sort_order' => 1]);
        EventPhoto::create(['event_id' => $event2026B->id, 'image_url' => 'galleries/2.jpg', 'sort_order' => 1]);
        EventPhoto::create(['event_id' => $event2026A->id, 'image_url' => 'galleries/3.jpg', 'sort_order' => 1]);

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Gallery')
                ->has('galleries', 2)
                ->where('galleries.0.year', 2026)
                ->where('galleries.0.events.0.title', 'Aksi Hijau')
                ->where('galleries.0.events.1.title', 'Ziarah Alam')
                ->where('galleries.1.year', 2024)
                ->where('galleries.1.events.0.title', 'Bakti Sosial')
                ->where('pagination.total', 3)
            );

        $this->assertNotNull($emptyEvent->id);
    }
}
