<?php

namespace Tests\Feature;

use App\Models\OrgMember;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrgStructureAndCmsTest extends TestCase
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

    public function test_guest_can_view_org_structure_grouped_by_dpi_and_divisions(): void
    {
        OrgMember::create([
            'name' => 'Ketua Umum',
            'position' => 'Ketua Umum',
            'division' => 'DPI',
            'period' => '2026/2027',
            'sort_order' => 1,
        ]);

        OrgMember::create([
            'name' => 'Koordinator Acara',
            'position' => 'Koordinator',
            'division' => 'Divisi Acara',
            'period' => '2026/2027',
            'sort_order' => 2,
        ]);

        OrgMember::create([
            'name' => 'Alumni Periode Lalu',
            'position' => 'Ketua Umum',
            'division' => 'DPI',
            'period' => '2025/2026',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('org-structure.index', ['period' => '2026/2027']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/OrgStructure')
            ->where('currentPeriod', '2026/2027')
            ->has('members.dpi', 1)
            ->has('members.divisions.Divisi Acara', 1)
            ->where('members.dpi.0.name', 'Ketua Umum')
        );
    }

    public function test_non_admin_cannot_access_cms_org_members(): void
    {
        $response = $this->actingAs($this->volunteer)->get(route('admin.org-members.index'));
        $response->assertStatus(404); // Stealth 404 per GPL-67
    }

    public function test_admin_can_create_org_member_with_photo_upload(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->create('profile.jpg', 400, 'image/jpeg');

        $payload = [
            'name' => 'Sekretaris Jenderal',
            'position' => 'Sekretaris',
            'division' => 'DPI',
            'period' => '2026/2027',
            'sort_order' => 2,
            'photo_file' => $photo,
            'social_links' => [
                'instagram' => 'https://instagram.com/sekjen',
                'linkedin' => 'https://linkedin.com/in/sekjen',
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.org-members.store'), $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('org_members', [
            'name' => 'Sekretaris Jenderal',
            'period' => '2026/2027',
            'division' => 'DPI',
        ]);

        $member = OrgMember::where('name', 'Sekretaris Jenderal')->first();
        $this->assertNotNull($member->photo_url);
        $this->assertEquals('https://instagram.com/sekjen', $member->social_links['instagram']);
    }

    public function test_admin_can_update_org_member_and_delete_old_photo(): void
    {
        Storage::fake('public');

        $photo1 = UploadedFile::fake()->create('foto1.jpg', 200, 'image/jpeg');
        $disk = config('filesystems.default_public_disk', 'public');
        $path1 = $photo1->storeAs('org_photos', 'foto1.jpg', $disk);
        $photo1Url = Storage::disk($disk)->url($path1);

        $member = OrgMember::create([
            'name' => 'Anggota Lama',
            'position' => 'Staff',
            'division' => 'Humas',
            'period' => '2026/2027',
            'photo_url' => $photo1Url,
            'sort_order' => 5,
        ]);

        $photo2 = UploadedFile::fake()->create('foto2.jpg', 300, 'image/jpeg');

        $response = $this->actingAs($this->admin)->put(route('admin.org-members.update', $member->id), [
            'name' => 'Anggota Baru Diperbarui',
            'position' => 'Koordinator Humas',
            'division' => 'Humas',
            'period' => '2026/2027',
            'sort_order' => 1,
            'photo_file' => $photo2,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('org_members', [
            'id' => $member->id,
            'name' => 'Anggota Baru Diperbarui',
            'position' => 'Koordinator Humas',
        ]);

        // Old photo should be deleted
        Storage::disk($disk)->assertMissing('org_photos/foto1.jpg');
    }

    public function test_admin_can_delete_org_member(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg');
        $disk = config('filesystems.default_public_disk', 'public');
        $path = $photo->storeAs('org_photos', 'foto.jpg', $disk);
        $photoUrl = Storage::disk($disk)->url($path);

        $member = OrgMember::create([
            'name' => 'Anggota Dihapus',
            'position' => 'Staff',
            'division' => 'Logistik',
            'period' => '2026/2027',
            'photo_url' => $photoUrl,
            'sort_order' => 10,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.org-members.destroy', $member->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('org_members', ['id' => $member->id]);
        Storage::disk($disk)->assertMissing('org_photos/foto.jpg');
    }
}
