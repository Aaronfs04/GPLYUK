<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicArticleController extends Controller
{
    /**
     * Display public list of published articles with search filter. (GPL-112)
     */
    public function index(Request $request): Response
    {
        $search = $request->query('search');

        $query = Article::query()
            ->where('status', 'published')
            ->with('author');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $articles = $query->orderBy('published_at', 'desc')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('Public/ArticlesIndex', [
            'articles' => $articles,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Display single article and paper reader view. (GPL-112)
     */
    public function show(Article $article): Response
    {
        // Only allow published articles unless user is admin
        if ($article->status !== 'published' && (! auth()->check() || ! auth()->user()->hasRole('admin'))) {
            abort(404, 'Artikel tidak ditemukan.');
        }

        $article->load('author');

        $relatedArticles = Article::where('status', 'published')
            ->where('id', '!=', $article->id)
            ->orderBy('published_at', 'desc')
            ->limit(3)
            ->get();

        return Inertia::render('Public/ArticleDetail', [
            'article' => $article,
            'relatedArticles' => $relatedArticles,
        ]);
    }
}
