<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Cms\StoreArticleRequest;
use App\Http\Requests\Admin\Cms\UpdateArticleRequest;
use App\Models\Article;
use App\Support\HtmlSanitizer;
use App\Support\MediaStorage;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    public function __construct(
        protected MediaStorage $mediaStorage
    ) {}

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

        return Inertia::render('Admin/Cms/Articles', [
            'articles' => $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString(),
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

        $coverUrl = $request->hasFile('cover_file')
            ? $this->mediaStorage->storePublicFile($request->file('cover_file'), 'articles/covers')
            : null;
        $pdfUrl = $request->hasFile('pdf_file')
            ? $this->mediaStorage->storePublicFile($request->file('pdf_file'), 'articles/pdfs')
            : null;

        Article::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . Str::lower(Str::random(5)),
            'content' => HtmlSanitizer::sanitize($validated['content']),
            'cover_url' => $coverUrl,
            'pdf_url' => $pdfUrl,
            'author_id' => auth()->id(),
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' ? Carbon::now('Asia/Jakarta') : null,
        ]);

        return redirect()->back()->with('success', 'Artikel berhasil dibuat.');
    }

    /**
     * Update an article with file rotation and XSS sanitization. (GPL-112)
     */
    public function update(UpdateArticleRequest $request, Article $article): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('cover_file')) {
            $this->mediaStorage->deletePublicUrl($article->cover_url);
            $validated['cover_url'] = $this->mediaStorage->storePublicFile($request->file('cover_file'), 'articles/covers');
        }

        if ($request->hasFile('pdf_file')) {
            $this->mediaStorage->deletePublicUrl($article->pdf_url);
            $validated['pdf_url'] = $this->mediaStorage->storePublicFile($request->file('pdf_file'), 'articles/pdfs');
        }

        $validated['content'] = HtmlSanitizer::sanitize($validated['content']);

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
        $this->mediaStorage->deletePublicUrl($article->cover_url);
        $this->mediaStorage->deletePublicUrl($article->pdf_url);
        $article->delete();

        return redirect()->back()->with('success', 'Artikel berhasil dihapus.');
    }
}
