<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->first();
        $adminId = $admin?->id ?? 1;

        Article::create([
            'title' => 'Strategi Konservasi Mangrove Berkelanjutan di Pesisir Jakarta',
            'slug' => 'strategi-konservasi-mangrove-berkelanjutan-pesisir-jakarta',
            'content' => '<p>Ekosistem mangrove memiliki peran krusial dalam menahan abrasi dan menyerap karbon biru secara masif. Melalui inisiatif GPL Yuk!, ribuan bibit telah ditanam dengan metode pemantauan berbasis digital.</p><h3>Hasil Observasi</h3><p>Tingkat kelangsungan hidup bibit mencapai 87% dalam kurun waktu 6 bulan pertama berkat pelibatan aktif relawan lokal.</p>',
            'author_id' => $adminId,
            'status' => 'published',
            'published_at' => Carbon::now('Asia/Jakarta')->subDays(3),
        ]);

        Article::create([
            'title' => 'Analisis Pengelolaan Sampah Plastik Rumah Tangga Menjadi Ecobrick',
            'slug' => 'analisis-pengelolaan-sampah-plastik-rumah-tangga-menjadi-ecobrick',
            'content' => '<p>Pengolahan limbah plastik anorganik dengan konsep circular economy terbukti mengurangi residu tempat pembuangan akhir hingga 24% pada skala komunitas binaan.</p>',
            'author_id' => $adminId,
            'status' => 'published',
            'published_at' => Carbon::now('Asia/Jakarta')->subDays(7),
        ]);

        Article::create([
            'title' => 'Draf Riset Potensi Karbon Biru di Teluk Jakarta (Dalam Telaah)',
            'slug' => 'draf-riset-potensi-karbon-biru-teluk-jakarta',
            'content' => '<p>Naskah ini masih dalam tahap review internal tim saintis.</p>',
            'author_id' => $adminId,
            'status' => 'draft',
        ]);
    }
}
