<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Attendance;
use App\Models\VolunteerApplication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $admin = DB::table('users')->where('email', 'admin@gplyuk.com')->first();
        $adminId = $admin ? $admin->id : 1;
        $now = Carbon::now();

        // Ambil volunteer users
        $volAcara = DB::table('users')->where('email', 'volunteer@gplyuk.com')->first();
        $volHumas = DB::table('users')->where('email', 'humas@gplyuk.com')->first();
        $volLogistik = DB::table('users')->where('email', 'logistik@gplyuk.com')->first();
        $volOperasional = DB::table('users')->where('email', 'operasional@gplyuk.com')->first();
        $pendingUser = DB::table('users')->where('email', 'pending@gplyuk.com')->first();

        // Ambil divisi
        $divAcara = DB::table('divisions')->where('slug', 'acara')->first();
        $divLogistik = DB::table('divisions')->where('slug', 'logistik')->first();

        // Buat dummy CV file di storage private jika belum ada
        $dummyCvPath = 'cvs/applications/sample-cv-pendaftar.pdf';
        $disk = config('filesystems.private_disk', 'local');
        if (!Storage::disk($disk)->exists($dummyCvPath)) {
            Storage::disk($disk)->put($dummyCvPath, "%PDF-1.4\n% Dummy CV Berkas Pendaftar Relawan GPL Yuk!\n1 0 obj\n<< /Title (Curriculum Vitae Relawan) >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF");
        }

        // =========================================================================
        // 1. EVENT HARI-H (AKTIF HARI INI) -> Portal Presensi Aktif & Checkbox Nyala
        // =========================================================================
        $eventTodayId = DB::table('events')->insertGetId([
            'title' => 'Aksi Tanam Mangrove & Bersih Pesisir (Hari Ini)',
            'slug' => 'aksi-tanam-mangrove-bersih-pesisir-hari-ini',
            'description' => 'Aksi gotong royong penanaman 500 bibit mangrove dan pembersihan sampah plastik di kawasan pesisir bersama seluruh relawan dan partisipan publik.',
            'location' => 'Pantai Indah Kapuk, Jakarta Utara',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => $now->copy()->startOfDay(),
            'end_at' => $now->copy()->endOfDay(),
            'quota' => 50,
            'banner_url' => null,
            'is_featured' => true,
            'form_schema' => json_encode([
                [
                    'id' => 'asal_institusi',
                    'label' => 'Asal Institusi / Komunitas',
                    'type' => 'text',
                    'required' => false,
                ],
            ]),
            'status' => 'ongoing',
            'created_by_id' => $adminId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // A. Daftarkan Relawan Internal ke Event Hari-H
        if ($volAcara) {
            $regId1 = DB::table('event_registrations')->insertGetId([
                'user_id' => $volAcara->id,
                'event_id' => $eventTodayId,
                'status' => 'registered',
                'approval_status' => 'accepted',
                'commitment_agreed' => true,
                'notes' => 'Siap membawa perlengkapan dokumentasi dan sound portable.',
                'created_at' => $now->copy()->subDays(2),
            ]);

            // Sudah diabsen hadir
            DB::table('attendances')->insert([
                'registration_id' => $regId1,
                'recorded_by_id' => $adminId,
                'check_in_time' => $now->copy()->setTime(7, 45, 12),
                'created_at' => $now->copy()->setTime(7, 45, 12),
            ]);
        }

        if ($volHumas) {
            DB::table('event_registrations')->insert([
                'user_id' => $volHumas->id,
                'event_id' => $eventTodayId,
                'status' => 'registered',
                'approval_status' => 'accepted',
                'commitment_agreed' => true,
                'notes' => 'Bertugas koordinasi media dan live streaming.',
                'created_at' => $now->copy()->subDays(2),
            ]);
            // Belum diabsen
        }

        if ($volLogistik) {
            DB::table('event_registrations')->insert([
                'user_id' => $volLogistik->id,
                'event_id' => $eventTodayId,
                'status' => 'registered',
                'approval_status' => 'accepted',
                'commitment_agreed' => true,
                'notes' => 'Mempersiapkan bibit dan cangkul.',
                'created_at' => $now->copy()->subDays(1),
            ]);
            // Belum diabsen
        }

        if ($volOperasional) {
            $regId4 = DB::table('event_registrations')->insertGetId([
                'user_id' => $volOperasional->id,
                'event_id' => $eventTodayId,
                'status' => 'registered',
                'approval_status' => 'accepted',
                'commitment_agreed' => true,
                'notes' => 'Koordinator lapangan dan safety briefing.',
                'created_at' => $now->copy()->subDays(2),
            ]);

            // Sudah diabsen hadir
            DB::table('attendances')->insert([
                'registration_id' => $regId4,
                'recorded_by_id' => $adminId,
                'check_in_time' => $now->copy()->setTime(7, 30, 00),
                'created_at' => $now->copy()->setTime(7, 30, 00),
            ]);
        }

        // B. Daftarkan Partisipan Publik (Guest) ke Event Hari-H
        $guest1Id = DB::table('event_registrations')->insertGetId([
            'user_id' => null,
            'event_id' => $eventTodayId,
            'guest_name' => 'Budi Santoso',
            'guest_email' => 'budi.santoso@gmail.com',
            'guest_wa' => '6281234567891',
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
            'created_at' => $now->copy()->subDays(3),
        ]);

        // Tamu 1 sudah check-in
        DB::table('attendances')->insert([
            'registration_id' => $guest1Id,
            'recorded_by_id' => $adminId,
            'check_in_time' => $now->copy()->setTime(8, 05, 20),
            'created_at' => $now->copy()->setTime(8, 05, 20),
        ]);

        // Tamu 2 belum check-in
        DB::table('event_registrations')->insert([
            'user_id' => null,
            'event_id' => $eventTodayId,
            'guest_name' => 'Siti Rahmawati',
            'guest_email' => 'siti.rahma@yahoo.com',
            'guest_wa' => '6281234567892',
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
            'created_at' => $now->copy()->subDays(2),
        ]);

        // Tamu 3 belum check-in
        DB::table('event_registrations')->insert([
            'user_id' => null,
            'event_id' => $eventTodayId,
            'guest_name' => 'Andi Pratama',
            'guest_email' => 'andi.pratama@gmail.com',
            'guest_wa' => '6281234567893',
            'status' => 'registered',
            'approval_status' => 'accepted',
            'commitment_agreed' => true,
            'created_at' => $now->copy()->subDays(1),
        ]);

        // Tamu 4 & 5: Status PENDING untuk uji tombol Terima/Tolak Admin (GPL-106)
        DB::table('event_registrations')->insert([
            'user_id' => null,
            'event_id' => $eventTodayId,
            'guest_name' => 'Rina Kusuma',
            'guest_email' => 'rina.kusuma@gmail.com',
            'guest_wa' => '6281234567894',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
            'answers' => json_encode(['asal_institusi' => 'Universitas Indonesia']),
            'created_at' => $now->copy()->subHours(5),
        ]);

        DB::table('event_registrations')->insert([
            'user_id' => null,
            'event_id' => $eventTodayId,
            'guest_name' => 'Dedi Wijaya',
            'guest_email' => 'dedi.wijaya@gmail.com',
            'guest_wa' => '6281234567895',
            'status' => 'registered',
            'approval_status' => 'pending',
            'commitment_agreed' => true,
            'answers' => json_encode(['asal_institusi' => 'Komunitas Hijau Jakarta']),
            'created_at' => $now->copy()->subHours(2),
        ]);

        // =========================================================================
        // 2. EVENT LAMPAU (SELESAI) -> Untuk Uji Switcher & Mode Riwayat (Read-Only)
        // =========================================================================
        $eventPastId = DB::table('events')->insertGetId([
            'title' => 'Workshop Ekoliterasi & Kompos Rumah Tangga (Selesai)',
            'slug' => 'workshop-ekoliterasi-kompos-rumah-tangga-selesai',
            'description' => 'Edukasi memilah sampah organik dan pembuatan pupuk kompos cair untuk ibu rumah tangga dan komunitas muda.',
            'location' => 'Aula Balai Warga, Kebayoran Baru',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => $now->copy()->subDays(6)->setTime(9, 0, 0),
            'end_at' => $now->copy()->subDays(6)->setTime(13, 0, 0),
            'quota' => 30,
            'banner_url' => null,
            'is_featured' => false,
            'status' => 'completed',
            'created_by_id' => $adminId,
            'created_at' => $now->copy()->subDays(10),
            'updated_at' => $now->copy()->subDays(6),
        ]);

        if ($volAcara) {
            $pastRegId = DB::table('event_registrations')->insertGetId([
                'user_id' => $volAcara->id,
                'event_id' => $eventPastId,
                'status' => 'registered',
                'approval_status' => 'accepted',
                'commitment_agreed' => true,
                'created_at' => $now->copy()->subDays(8),
            ]);

            DB::table('attendances')->insert([
                'registration_id' => $pastRegId,
                'recorded_by_id' => $adminId,
                'check_in_time' => $now->copy()->subDays(6)->setTime(9, 10, 0),
                'created_at' => $now->copy()->subDays(6)->setTime(9, 10, 0),
            ]);
        }

        // =========================================================================
        // 3. EVENT MASA DEPAN (UPCOMING - PUBLIC + FORM SCHEMA WAJIB)
        // =========================================================================
        DB::table('events')->insert([
            'title' => 'Gerakan Bersih Sungai Ciliwung & Pilah Sampah (Akan Datang)',
            'slug' => 'gerakan-bersih-sungai-ciliwung-pilah-sampah-akan-datang',
            'description' => 'Aksi susur sungai dan pengangkutan sampah anorganik bersama para penggiat lingkungan se-Jabodetabek.',
            'location' => 'Bantaran Ciliwung, Matraman',
            'location_type' => 'physical',
            'category' => 'public',
            'start_at' => $now->copy()->addDays(7)->setTime(8, 0, 0),
            'end_at' => $now->copy()->addDays(7)->setTime(14, 0, 0),
            'quota' => 80,
            'banner_url' => null,
            'is_featured' => true,
            'form_schema' => json_encode([
                [
                    'id' => 'asal_institusi',
                    'label' => 'Asal Institusi / Komunitas',
                    'type' => 'text',
                    'required' => true,
                ],
                [
                    'id' => 'bawa_tumbler',
                    'label' => 'Apakah bersedia membawa tumbler minum sendiri?',
                    'type' => 'select',
                    'required' => true,
                    'options' => ['Ya, siap membawa', 'Belum memiliki'],
                ],
            ]),
            'status' => 'upcoming',
            'created_by_id' => $adminId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // =========================================================================
        // 4. EVENT KHUSUS INTERNAL (UPCOMING - INTERNAL ONLY)
        // =========================================================================
        DB::table('events')->insert([
            'title' => 'Rapat Koordinasi & Pelatihan Relawan Internal GPL',
            'slug' => 'rapat-koordinasi-pelatihan-relawan-internal-gpl',
            'description' => 'Sesi pembekalan teknis lapangan khusus relawan aktif dan pengurus DPI GPL Yuk!.',
            'location' => 'Sekretariat GPL Yuk! (Hybrid Zoom)',
            'location_type' => 'virtual',
            'category' => 'internal',
            'start_at' => $now->copy()->addDays(5)->setTime(10, 0, 0),
            'end_at' => $now->copy()->addDays(5)->setTime(13, 0, 0),
            'quota' => 25,
            'banner_url' => null,
            'is_featured' => false,
            'form_schema' => json_encode([]),
            'status' => 'upcoming',
            'created_by_id' => $adminId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // =========================================================================
        // 4. SAMPLE PELAMAR RELAWAN (Untuk Uji Panel Admin /admin/rekrutmen GPL-71)
        // =========================================================================
        if ($pendingUser && $divAcara) {
            // Pelamar 1: Pending (Menunggu Keputusan)
            DB::table('volunteer_applications')->insert([
                'user_id' => $pendingUser->id,
                'division_choice_id' => $divAcara->id,
                'cv_path' => $dummyCvPath,
                'cv_original_name' => 'Curriculum-Vitae-Calon-Relawan.pdf',
                'status' => 'pending',
                'admin_note' => null,
                'created_at' => $now->copy()->subHours(3),
                'updated_at' => $now->copy()->subHours(3),
            ]);
        }

        // Pelamar 2: Dummy Pending User Tambahan
        $dummyApplicantId = DB::table('users')->insertGetId([
            'name' => 'Maya Kartika (Pelamar)',
            'email' => 'maya.pelamar@gmail.com',
            'password' => bcrypt('password123'),
            'phone_number' => '6287712345678',
            'role_id' => DB::table('roles')->where('slug', 'pending')->value('id'),
            'division_id' => null,
            'is_active' => true,
            'email_verified_at' => $now,
            'created_at' => $now->copy()->subDays(1),
            'updated_at' => $now->copy()->subDays(1),
        ]);

        if ($divLogistik) {
            DB::table('volunteer_applications')->insert([
                'user_id' => $dummyApplicantId,
                'division_choice_id' => $divLogistik->id,
                'cv_path' => $dummyCvPath,
                'cv_original_name' => 'CV-Maya-Kartika-Logistik.pdf',
                'status' => 'pending',
                'admin_note' => null,
                'created_at' => $now->copy()->subHours(6),
                'updated_at' => $now->copy()->subHours(6),
            ]);
        }
    }
}
