<?php

namespace App\Http\Controllers;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Illuminate\Contracts\View\View;

final class ArticleController extends Controller
{
    public function index(): View
    {
        return view('public.articles.index', [
            'articles' => Article::query()
                ->published()
                ->with('category')
                ->latest('published_at')
                ->paginate(9),
        ]);
    }

    public function show(Article $article): View
    {
        abort_unless(
            $article->status === ArticleStatus::Published
                && $article->published_at !== null
                && $article->published_at->lessThanOrEqualTo(now()),
            404,
        );

        return view('public.articles.show', [
            'article' => $article->load('category'),
            'relatedArticles' => Article::query()
                ->published()
                ->whereKeyNot($article->getKey())
                ->with('category')
                ->latest('published_at')
                ->limit(3)
                ->get(),
        ]);
    }
}
