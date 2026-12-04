<?php

namespace Database\Seeders;

use App\Models\OrgMember;
use Illuminate\Database\Seeder;

class OrgMemberSeeder extends Seeder
{
    public function run(): void
    {
        // DPI 2026/2027
        OrgMember::create([
            'name' => 'Fawwaz Sidiq Nurseto',
            'position' => 'Ketua Umum',
            'division' => 'DPI',
            'period' => '2026/2027',
            'sort_order' => 1,
            'social_links' => ['instagram' => 'https://instagram.com/fawwaz', 'linkedin' => 'https://linkedin.com/in/fawwaz'],
        ]);

        OrgMember::create([
            'name' => 'Amerta Bestari',
            'position' => 'Sekretaris Jenderal',
            'division' => 'DPI',
            'period' => '2026/2027',
            'sort_order' => 2,
            'social_links' => ['instagram' => 'https://instagram.com/amerta'],
        ]);

        OrgMember::create([
            'name' => 'Dhia Rafy',
            'position' => 'Bendahara Umum',
            'division' => 'DPI',
            'period' => '2026/2027',
            'sort_order' => 3,
            'social_links' => ['instagram' => 'https://instagram.com/dhia'],
        ]);

        // Divisi Acara 2026/2027
        OrgMember::create([
            'name' => 'Aaron Faustine',
            'position' => 'Koordinator Divisi Acara',
            'division' => 'Divisi Acara',
            'period' => '2026/2027',
            'sort_order' => 4,
        ]);

        // Divisi Humas 2026/2027
        OrgMember::create([
            'name' => 'Lalu Radithya',
            'position' => 'Koordinator Divisi Humas',
            'division' => 'Divisi Humas',
            'period' => '2026/2027',
            'sort_order' => 5,
        ]);

        // Periode Sebelumnya 2025/2026
        OrgMember::create([
            'name' => 'Demisioner Ketua',
            'position' => 'Ketua Umum',
            'division' => 'DPI',
            'period' => '2025/2026',
            'sort_order' => 1,
        ]);
    }
}
