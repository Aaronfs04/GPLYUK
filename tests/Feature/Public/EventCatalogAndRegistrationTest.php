<?php

namespace Tests\Feature\Public;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCatalogAndRegistrationTest extends TestCase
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
            'email_verified_at' => now(),
        ]);

        $this->volunteer = User::create([
            'name' => 'Volunteer Fulan',
            'email' => 'volunteer@gplyuk.com',
            'password' => bcrypt('password123'),
            'role_id' => $volunteerRole->id,
            'phone_number' => '628222222222',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_guest_can_browse_event_catalog_with_filters(): void
    {
        Event::create([
            'title' => 'Aksi Tanam Pohon Mangrove',
            'slug' => 'aksi-tanam-pohon-mangrove',
            'description' => 'Aksi penanaman mangrove di pesisir',
            'location' => 'Pantai Indah',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(5),
            'end_at' => Carbon::now()->addDays(5)->addHours(3),
            'quota' => 20,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        Event::create([
            'title' => 'Internal Meeting DPI',
            'slug' => 'internal-meeting-dpi',
            'description' => 'Rapat koordinasi divisi',
            'location' => 'Kantor GPL',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => Carbon::now()->addDays(6),
            'end_at' => Carbon::now()->addDays(6)->addHours(2),
            'quota' => 15,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->get(route('events.index', ['category' => 'public', 'search' => 'Mangrove']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/EventsCatalog')
            ->has('events.data', 1)
            ->where('events.data.0.title', 'Aksi Tanam Pohon Mangrove')
        );
    }

    public function test_guest_can_view_event_detail(): void
    {
        $event = Event::create([
            'title' => 'Workshop Daur Ulang Sampah',
            'slug' => 'workshop-daur-ulang-sampah',
            'description' => 'Pelatihan membuat kompos',
            'location' => 'Balai Warga',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(3),
            'end_at' => Carbon::now()->addDays(3)->addHours(4),
            'quota' => 30,
            'price' => 0,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->get(route('events.show', $event->slug));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/EventDetail')
            ->where('event.slug', 'workshop-daur-ulang-sampah')
            ->where('isRegistered', false)
        );
    }

    public function test_guest_can_register_for_public_event_with_form_schema(): void
    {
        $event = Event::create([
            'title' => 'Bersih Sungai Ciliwung',
            'slug' => 'bersih-sungai-ciliwung',
            'description' => 'Aksi pungut sampah',
            'location' => 'Bantaran Ciliwung',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(4),
            'end_at' => Carbon::now()->addDays(4)->addHours(3),
            'quota' => 50,
            'price' => 0,
            'status' => 'upcoming',
            'form_schema' => [
                [
                    'id' => 'bawa_sarung_tangan',
                    'label' => 'Apakah membawa sarung tangan sendiri?',
                    'type' => 'select',
                    'required' => true,
                    'options' => ['Ya', 'Tidak'],
                ],
            ],
            'created_by_id' => $this->admin->id,
        ]);

        $payload = [
            'guest_name' => 'Ahmad Dahlan',
            'guest_email' => 'ahmad@example.com',
            'guest_wa' => '081298765432',
            'commitment_agreed' => true,
            'answers' => [
                'bawa_sarung_tangan' => 'Ya',
            ],
        ];

        $response = $this->post(route('events.register', $event->slug), $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'user_id' => null,
            'guest_name' => 'Ahmad Dahlan',
            'guest_email' => 'ahmad@example.com',
            'guest_wa' => '6281298765432', // Normalized
            'approval_status' => 'pending',
        ]);
    }

    public function test_guest_registration_fails_validation_for_required_form_schema_question(): void
    {
        $event = Event::create([
            'title' => 'Workshop Konservasi',
            'slug' => 'workshop-konservasi',
            'description' => 'Pelatihan',
            'location' => 'Aula',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => Carbon::now()->addDays(4),
            'end_at' => Carbon::now()->addDays(4)->addHours(3),
            'quota' => 20,
            'status' => 'upcoming',
            'form_schema' => [
                [
                    'id' => 'asal_institusi',
                    'label' => 'Asal Institusi / Kampus',
                    'type' => 'text',
                    'required' => true,
                ],
            ],
            'created_by_id' => $this->admin->id,
        ]);

        $payload = [
            'guest_name' => 'Ahmad Dahlan',
            'guest_email' => 'ahmad@example.com',
            'guest_wa' => '081298765432',
            'commitment_agreed' => true,
            'answers' => [], // Missing required question
        ];

        $response = $this->post(route('events.register', $event->slug), $payload);
        $response->assertSessionHasErrors('answers.asal_institusi');
    }

    public function test_guest_cannot_register_for_internal_event(): void
    {
        $event = Event::create([
            'title' => 'Pelatihan Internal Pengurus',
            'slug' => 'pelatihan-internal-pengurus',
            'description' => 'Khusus internal',
            'location' => 'Kantor',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(3),
            'quota' => 10,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $payload = [
            'guest_name' => 'Publik Usil',
            'guest_email' => 'usil@example.com',
            'guest_wa' => '081234567890',
            'commitment_agreed' => true,
        ];

        $response = $this->post(route('events.register', $event->slug), $payload);
        $response->assertSessionHasErrors('category');
    }

    public function test_volunteer_can_register_and_is_auto_accepted(): void
    {
        $event = Event::create([
            'title' => 'Aksi Tanam Pohon Relawan',
            'slug' => 'aksi-tanam-pohon-relawan',
            'description' => 'Aksi bersama relawan',
            'location' => 'Taman Nasional',
            'location_type' => 'physical',
            'category' => 'internal',
            'start_at' => Carbon::now()->addDays(3),
            'end_at' => Carbon::now()->addDays(3)->addHours(4),
            'quota' => 10,
            'status' => 'upcoming',
            'created_by_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->volunteer)->post(route('events.register', $event->slug), [
            'commitment_agreed' => true,
            'answers' => [],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'user_id' => $this->volunteer->id,
            'approval_status' => 'accepted', // Auto accepted
        ]);
    }
}
