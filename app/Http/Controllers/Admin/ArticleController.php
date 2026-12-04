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
     * Uses DOMDocument allowlist so unquoted attributes, HTML entities,
     * <form action>, and unsafe URI schemes cannot bypass sanitization.
     */
    protected function sanitizeHtml(?string $html): string
    {
        if (! $html) {
            return '';
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prevUseErrors = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="__gpl_root__">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $root = null;
        foreach ($doc->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === '__gpl_root__') {
                $root = $div;
                break;
            }
        }

        if (! $root) {
            return '';
        }

        $dropWithChildren = [
            'script', 'iframe', 'object', 'embed', 'style', 'form', 'svg', 'math',
            'meta', 'link', 'base', 'template', 'noscript', 'textarea', 'button', 'input', 'select',
        ];
        $allowedTags = [
            'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'del',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li',
            'blockquote', 'pre', 'code', 'hr', 'a', 'img', 'figure', 'figcaption',
            'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span', 'div',
        ];
        $allowedAttrs = [
            'a' => ['href', 'title', 'target', 'rel'],
            'img' => ['src', 'alt', 'title'],
        ];

        $sanitizeNode = function (\DOMNode $node) use (&$sanitizeNode, $root, $dropWithChildren, $allowedTags, $allowedAttrs): void {
            if (! ($node instanceof \DOMElement)) {
                return;
            }

            $tag = strtolower($node->nodeName);
            if ($node !== $root && in_array($tag, $dropWithChildren, true)) {
                $node->parentNode?->removeChild($node);

                return;
            }

            foreach (iterator_to_array($node->childNodes) as $child) {
                $sanitizeNode($child);
            }

            if ($node === $root) {
                return;
            }

            if (! in_array($tag, $allowedTags, true)) {
                while ($node->firstChild) {
                    $node->parentNode?->insertBefore($node->firstChild, $node);
                }
                $node->parentNode?->removeChild($node);

                return;
            }

            $allowedForTag = $allowedAttrs[$tag] ?? [];
            $attrNames = [];
            foreach ($node->attributes as $attr) {
                $attrNames[] = $attr->nodeName;
            }

            foreach ($attrNames as $attrName) {
                $lower = strtolower($attrName);
                if (! in_array($lower, $allowedForTag, true)) {
                    $node->removeAttribute($attrName);
                    continue;
                }

                if ($lower === 'href' || $lower === 'src') {
                    $normalized = preg_replace('/[\x00-\x20]+/', '', $node->getAttribute($attrName));
                    $isSafeScheme = preg_match('/^(https?|mailto):/i', $normalized) === 1;
                    $isSafeRelative = preg_match('/^(\/(?!\/)|#|\?|\.\.?\/)/', $normalized) === 1
                        || preg_match('/^[^:\/?#]+(?:[\/?#]|$)/', $normalized) === 1;

                    if ($normalized === '' || (! $isSafeScheme && ! $isSafeRelative)) {
                        $node->removeAttribute($attrName);
                    }
                }
            }

            if ($tag === 'a' && strtolower($node->getAttribute('target')) === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        };

        $sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $doc->saveHTML($child);
        }

        return trim($output);
    }
}
