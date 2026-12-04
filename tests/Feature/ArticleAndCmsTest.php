<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleAndCmsTest extends TestCase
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

    public function test_guest_can_view_published_articles_and_search(): void
    {
        Article::create([
            'title' => 'Riset Konservasi Gambut',
            'slug' => 'riset-konservasi-gambut',
            'content' => '<p>Analisis lahan basah di Sumatera.</p>',
            'author_id' => $this->admin->id,
            'status' => 'published',
            'published_at' => Carbon::now()->subDays(2),
        ]);

        Article::create([
            'title' => 'Draft Artikel Belum Rilis',
            'slug' => 'draft-artikel-belum-rilis',
            'content' => '<p>Masih draft.</p>',
            'author_id' => $this->admin->id,
            'status' => 'draft',
        ]);

        $response = $this->get(route('articles.index', ['search' => 'Gambut']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/ArticlesIndex')
            ->has('articles.data', 1)
            ->where('articles.data.0.title', 'Riset Konservasi Gambut')
        );
    }

    public function test_guest_cannot_view_draft_article_detail(): void
    {
        $draft = Article::create([
            'title' => 'Draft Rahasia',
            'slug' => 'draft-rahasia',
            'content' => '<p>Konten draft.</p>',
            'author_id' => $this->admin->id,
            'status' => 'draft',
        ]);

        $response = $this->get(route('articles.show', $draft->slug));
        $response->assertStatus(404);
    }

    public function test_non_admin_cannot_access_cms_articles(): void
    {
        $response = $this->actingAs($this->volunteer)->get(route('admin.articles.index'));
        $response->assertStatus(404); // Stealth 404 per GPL-67
    }

    public function test_admin_can_create_article_with_stored_xss_sanitization_and_files(): void
    {
        Storage::fake('public');

        $cover = UploadedFile::fake()->create('cover.jpg', 500, 'image/jpeg');
        $pdf = UploadedFile::fake()->create('paper.pdf', 1024, 'application/pdf');

        // Content with malicious Stored XSS vectors
        $maliciousContent = '<h2>Hasil Penelitian</h2><p>Pemanasan global semakin nyata.</p><script>alert("Hacked!")</script><img src="x" onerror="alert(1)"><a href="javascript:stealCookie()">Klik Sini</a><iframe src="http://evil.com"></iframe>';

        $payload = [
            'title' => 'Dampak Krisis Iklim Terhadap Ekosistem Mangrove',
            'content' => $maliciousContent,
            'status' => 'published',
            'cover_file' => $cover,
            'pdf_file' => $pdf,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.articles.store'), $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('articles', [
            'title' => 'Dampak Krisis Iklim Terhadap Ekosistem Mangrove',
            'status' => 'published',
            'author_id' => $this->admin->id,
        ]);

        $article = Article::where('title', 'Dampak Krisis Iklim Terhadap Ekosistem Mangrove')->first();
        $this->assertNotNull($article->cover_url);
        $this->assertNotNull($article->pdf_url);
        $this->assertNotNull($article->published_at);

        // Verify Stored XSS was thoroughly sanitized
        $this->assertStringNotContainsString('<script>', $article->content);
        $this->assertStringNotContainsString('alert("Hacked!")', $article->content);
        $this->assertStringNotContainsString('onerror=', $article->content);
        $this->assertStringNotContainsString('javascript:', $article->content);
        $this->assertStringNotContainsString('<iframe>', $article->content);
        $this->assertStringContainsString('<h2>Hasil Penelitian</h2>', $article->content);
    }

    public function test_admin_can_update_article_and_delete_old_files(): void
    {
        Storage::fake('public');
        $disk = config('filesystems.default_public_disk', 'public');

        $cover1 = UploadedFile::fake()->create('cover1.jpg', 200, 'image/jpeg');
        $path1 = $cover1->storeAs('articles/covers', 'cover1.jpg', $disk);
        $cover1Url = Storage::disk($disk)->url($path1);

        $article = Article::create([
            'title' => 'Judul Artikel Lama',
            'slug' => 'judul-artikel-lama',
            'content' => '<p>Konten lama.</p>',
            'cover_url' => $cover1Url,
            'author_id' => $this->admin->id,
            'status' => 'draft',
        ]);

        $cover2 = UploadedFile::fake()->create('cover2.jpg', 300, 'image/jpeg');

        $response = $this->actingAs($this->admin)->put(route('admin.articles.update', $article->id), [
            'title' => 'Judul Artikel Baru Diperbarui',
            'content' => '<p>Konten baru diperbarui.</p>',
            'status' => 'published',
            'cover_file' => $cover2,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'Judul Artikel Baru Diperbarui',
            'status' => 'published',
        ]);

        // Old cover file must be deleted
        Storage::disk($disk)->assertMissing('articles/covers/cover1.jpg');
    }

    public function test_admin_can_delete_article(): void
    {
        Storage::fake('public');
        $disk = config('filesystems.default_public_disk', 'public');

        $cover = UploadedFile::fake()->create('cover.jpg', 200, 'image/jpeg');
        $path = $cover->storeAs('articles/covers', 'cover.jpg', $disk);
        $coverUrl = Storage::disk($disk)->url($path);

        $article = Article::create([
            'title' => 'Artikel Akan Dihapus',
            'slug' => 'artikel-akan-dihapus',
            'content' => '<p>Konten.</p>',
            'cover_url' => $coverUrl,
            'author_id' => $this->admin->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.articles.destroy', $article->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
        Storage::disk($disk)->assertMissing('articles/covers/cover.jpg');
    }

    public function test_article_html_sanitizer_blocks_unquoted_entity_and_form_xss_vectors(): void
    {
        $payload = [
            'title' => 'Uji Keamanan XSS Lengkap',
            'content' => '<p>Halo</p><a href="https://gplyuk.org">Safe</a>'
                . '<a href=javascript:alert(1)>Unquoted</a>'
                . '<a href="&#x6a;avascript:alert(1)">Entity</a>'
                . '<form action="javascript:alert(1)"><button>Go</button></form>'
                . '<svg/onload=alert(1)>',
            'status' => 'published',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.articles.store'), $payload);
        $response->assertRedirect();

        $article = Article::where('title', 'Uji Keamanan XSS Lengkap')->firstOrFail();

        $this->assertStringContainsString('<p>Halo</p>', $article->content);
        $this->assertStringContainsString('<a href="https://gplyuk.org">Safe</a>', $article->content);
        $this->assertStringNotContainsString('javascript:', strtolower($article->content));
        $this->assertStringNotContainsString('<form', strtolower($article->content));
        $this->assertStringNotContainsString('<button', strtolower($article->content));
        $this->assertStringNotContainsString('<svg', strtolower($article->content));
        $this->assertStringNotContainsString('onload', strtolower($article->content));
    }
}
