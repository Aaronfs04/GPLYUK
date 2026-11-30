<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreArticleRequest;
use App\Http\Requests\Admin\UpdateArticleRequest;
use App\Models\Article;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    /**
     * Display paginated articles with status and search filters. (GPL-112)
     */
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = Article::query()->with('author');

        if ($status && in_array($status, ['draft', 'published'], true)) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $articles = $query->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Cms/Articles', [
            'articles' => $articles,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a newly created article with stored XSS sanitization and file uploads. (GPL-112)
     */
    public function store(StoreArticleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $disk = config('filesystems.default_public_disk', 'public');

        $coverUrl = null;
        if ($request->hasFile('cover_file')) {
            $file = $request->file('cover_file');
            $filename = Str::uuid() . '.' . $file->extension();
            $path = $file->storeAs('articles/covers', $filename, $disk);
            $coverUrl = Storage::disk($disk)->url($path);
        }

        $pdfUrl = null;
        if ($request->hasFile('pdf_file')) {
            $file = $request->file('pdf_file');
            $filename = Str::uuid() . '.' . $file->extension();
            $path = $file->storeAs('articles/pdfs', $filename, $disk);
            $pdfUrl = Storage::disk($disk)->url($path);
        }

        $slug = Str::slug($validated['title']) . '-' . Str::lower(Str::random(5));
        $sanitizedContent = $this->sanitizeHtml($validated['content']);

        Article::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'content' => $sanitizedContent,
            'cover_url' => $coverUrl,
            'pdf_url' => $pdfUrl,
            'author_id' => auth()->id(),
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' ? Carbon::now('Asia/Jakarta') : null,
        ]);

        return redirect()->back()->with('success', 'Artikel berhasil dibuat.');
    }

    /**
     * Update an article with file rotation and sanitization. (GPL-112)
     */
    public function update(UpdateArticleRequest $request, Article $article): RedirectResponse
    {
        $validated = $request->validated();
        $disk = config('filesystems.default_public_disk', 'public');

        if ($request->hasFile('cover_file')) {
            $file = $request->file('cover_file');
            $filename = Str::uuid() . '.' . $file->extension();
            $path = $file->storeAs('articles/covers', $filename, $disk);

            if ($article->cover_url) {
                $oldPath = str_replace(Storage::disk($disk)->url(''), '', $article->cover_url);
                if ($oldPath && Storage::disk($disk)->exists($oldPath)) {
                    Storage::disk($disk)->delete($oldPath);
                }
            }

            $validated['cover_url'] = Storage::disk($disk)->url($path);
        }

        if ($request->hasFile('pdf_file')) {
            $file = $request->file('pdf_file');
            $filename = Str::uuid() . '.' . $file->extension();
            $path = $file->storeAs('articles/pdfs', $filename, $disk);

            if ($article->pdf_url) {
                $oldPath = str_replace(Storage::disk($disk)->url(''), '', $article->pdf_url);
                if ($oldPath && Storage::disk($disk)->exists($oldPath)) {
                    Storage::disk($disk)->delete($oldPath);
                }
            }

            $validated['pdf_url'] = Storage::disk($disk)->url($path);
        }

        $validated['content'] = $this->sanitizeHtml($validated['content']);

        if ($validated['status'] === 'published' && ! $article->published_at) {
            $validated['published_at'] = Carbon::now('Asia/Jakarta');
        }

        unset($validated['cover_file'], $validated['pdf_file']);
        $article->update($validated);

        return redirect()->back()->with('success', 'Artikel berhasil diperbarui.');
    }

    /**
     * Delete an article and its uploaded files. (GPL-112)
     */
    public function destroy(Article $article): RedirectResponse
    {
        $disk = config('filesystems.default_public_disk', 'public');

        if ($article->cover_url) {
            $path = str_replace(Storage::disk($disk)->url(''), '', $article->cover_url);
            if ($path && Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }

        if ($article->pdf_url) {
            $path = str_replace(Storage::disk($disk)->url(''), '', $article->pdf_url);
            if ($path && Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }

        $article->delete();

        return redirect()->back()->with('success', 'Artikel berhasil dihapus.');
    }

    /**
     * Stored XSS Sanitization per AGENTS.md Section 7.4.
     * Strips malicious tags (<script>, <iframe>, <object>, <embed>, <style>),
     * inline event handlers (on*), and pseudo-protocols (javascript:, data:).
     */
    protected function sanitizeHtml(?string $html): string
    {
        if (! $html) {
            return '';
        }

        // Strip dangerous tags including body
        $cleaned = preg_replace('/<(script|iframe|object|embed|style)\b[^>]*>(.*?)<\/\1>/is', '', $html);
        $cleaned = preg_replace('/<(script|iframe|object|embed|style)\b[^>]*\/?>/is', '', $cleaned);

        // Strip inline event attributes like onclick, onerror, onload, etc.
        $cleaned = preg_replace('/\s*on[a-zA-Z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned);

        // Strip javascript: URLs
        $cleaned = preg_replace('/(href|src)\s*=\s*("|\')\s*(javascript|data):[^\'"]*("|\')/i', '$1=""', $cleaned);

        return trim($cleaned);
    }
}
