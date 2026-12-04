<?php

namespace Tests\Feature\Admin;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $volunteer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $volunteerRole = Role::firstOrCreate(['slug' => 'volunteer'], ['name' => 'Volunteer']);

        $this->admin = User::create([
            'name' => 'Admin GPL',
            'email' => 'admin@gplyuk.com',
            'password' => bcrypt('password123'),
            'role_id' => $adminRole->id,
            'phone_number' => '628111111111',
            'is_active' => true,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->volunteer = User::create([
            'name' => 'Volunteer Fulan',
            'email' => 'volunteer@gplyuk.com',
            'password' => bcrypt('password123'),
            'role_id' => $volunteerRole->id,
            'phone_number' => '628222222222',
            'is_active' => true,
        ]);
        $this->volunteer->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_non_admin_cannot_access_event_crud(): void
    {
        $response = $this->actingAs($this->volunteer)->get(route('admin.events.index'));
        $response->assertStatus(404); // Stealth 404 protection per GPL-67
    }

    public function test_admin_can_view_events_list_with_filters(): void
    {
        Event::create([
            'title' => 'Webinar Lingkungan',
            'slug' => 'webinar-lingkungan',
            'description' => 'Diskusi online',
            'location' => 'Zoom',
            'location_type' => 'virtual',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(2),
            'quota' => 50,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.events.index', ['status' => 'upcoming', 'search' => 'Webinar']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Events/Index')
            ->has('events.data', 1)
            ->where('events.data.0.title', 'Webinar Lingkungan')
        );
    }

    public function test_admin_can_create_event_with_banner_and_form_schema(): void
    {
        Storage::fake('public');

        $banner = UploadedFile::fake()->create('poster.jpg', 500, 'image/jpeg');

        $payload = [
            'title' => 'Aksi Tanam 1000 Mangrove',
            'description' => 'Aksi konservasi pesisir pantai',
            'location' => 'Pantai Marunda',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(7)->format('Y-m-d H:i:s'),
            'end_at' => Carbon::now()->addDays(7)->addHours(5)->format('Y-m-d H:i:s'),
            'quota' => 100,
            'price' => 0,
            'is_featured' => true,
            'banner_file' => $banner,
            'form_schema' => [
                [
                    'id' => 'ukuran_kaos',
                    'label' => 'Ukuran Kaos Relawan',
                    'type' => 'select',
                    'required' => true,
                    'options' => ['S', 'M', 'L', 'XL'],
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('events', [
            'title' => 'Aksi Tanam 1000 Mangrove',
            'category' => 'public',
            'quota' => 100,
            'is_featured' => 1,
        ]);

        $event = Event::where('title', 'Aksi Tanam 1000 Mangrove')->first();
        $this->assertNotNull($event->banner_url);
        $this->assertCount(1, $event->form_schema);
        $this->assertEquals('ukuran_kaos', $event->form_schema[0]['id']);
    }

    public function test_featured_event_cannot_exceed_maximum_two_active(): void
    {
        Event::create([
            'title' => 'Featured 1',
            'slug' => 'featured-1',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(1),
            'end_at' => Carbon::now()->addDays(1)->addHours(2),
            'quota' => 10,
            'is_featured' => true,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        Event::create([
            'title' => 'Featured 2',
            'slug' => 'featured-2',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(2),
            'quota' => 10,
            'is_featured' => true,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        // Attempting to create 3rd featured event must fail validation
        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'title' => 'Featured 3 (Should Fail)',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(3)->format('Y-m-d H:i:s'),
            'end_at' => Carbon::now()->addDays(3)->addHours(2)->format('Y-m-d H:i:s'),
            'quota' => 10,
            'is_featured' => true,
        ]);

        $response->assertSessionHasErrors('is_featured');
    }

    public function test_admin_can_delete_event_with_zero_registrations(): void
    {
        $event = Event::create([
            'title' => 'Event Kosong',
            'slug' => 'event-kosong',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(2),
            'quota' => 10,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.events.destroy', $event->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_delete_event_with_registrations_cancels_event_instead_of_physical_delete(): void
    {
        $event = Event::create([
            'title' => 'Event Ada Pendaftar',
            'slug' => 'event-ada-pendaftar',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(2),
            'quota' => 10,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Peserta Satu',
            'guest_email' => 'peserta@example.com',
            'guest_wa' => '6281234567890',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.events.destroy', $event->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Row must still exist in DB with status = 'cancelled'
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_completed_and_cancelled_featured_events_do_not_block_active_featured_events(): void
    {
        foreach (['completed', 'cancelled'] as $idx => $status) {
            Event::create([
                'title' => "Featured {$status}",
                'slug' => "featured-{$status}-{$idx}",
                'description' => 'Desc',
                'location' => 'Loc',
                'location_type' => 'physical',
                'category' => 'public',
                'start_at' => Carbon::now()->subDays(5),
                'end_at' => Carbon::now()->subDays(5)->addHours(2),
                'quota' => 10,
                'is_featured' => true,
                'status' => $status,
                'created_by_id' => $this->admin->id,
            ]);
        }

        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'title' => 'Active Featured Event',
            'description' => 'Desc',
            'location' => 'Loc',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(2)->toDateTimeString(),
            'end_at' => Carbon::now()->addDays(2)->addHours(2)->toDateTimeString(),
            'quota' => 15,
            'is_featured' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('events', ['title' => 'Active Featured Event', 'is_featured' => true]);
    }

    public function test_banner_upload_converts_to_webp_or_falls_back_gracefully(): void
    {
        Storage::fake('public');

        $banner = UploadedFile::fake()->createWithContent(
            'poster.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );

        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'title' => 'Event Dengan Poster Banner',
            'description' => 'Deskripsi event banner',
            'location' => 'Jakarta',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(4)->toDateTimeString(),
            'end_at' => Carbon::now()->addDays(4)->addHours(3)->toDateTimeString(),
            'quota' => 25,
            'banner_file' => $banner,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $event = Event::where('title', 'Event Dengan Poster Banner')->firstOrFail();
        $this->assertStringContainsString('/banners/', $event->banner_url);
        if (function_exists('imagewebp')) {
            $this->assertStringEndsWith('.webp', $event->banner_url);
        }
    }
}
