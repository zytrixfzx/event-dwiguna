<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteUnreferencedFile;
use App\Enums\ArticleStatus;
use App\Http\Requests\SaveArticleRequest;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ArticleController extends Controller
{
    public function index(): View
    {
        return view('admin.articles.index', [
            'articles' => Article::query()->with('category')->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.articles.form', [
            'article' => new Article(['status' => ArticleStatus::Draft, 'published_at' => now()]),
            'categories' => ArticleCategory::query()->orderBy('name')->get(),
            'statuses' => ArticleStatus::cases(),
        ]);
    }

    public function store(SaveArticleRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['thumbnail', 'published_at']);
        $data['published_at'] = $request->input('status') === ArticleStatus::Published->value
            ? ($request->input('published_at') ?: now())
            : null;

        $thumbnailPath = null;

        if ($request->hasFile('thumbnail')) {
            $storedPath = $request->file('thumbnail')->store('articles', 'public');

            if (! is_string($storedPath)) {
                throw new RuntimeException('Gagal menyimpan thumbnail artikel.');
            }

            $thumbnailPath = $storedPath;
            $data['thumbnail_path'] = $storedPath;
        }

        try {
            $article = DB::transaction(fn (): Article => Article::query()->create(
                $data + ['author_id' => auth()->id()],
            ));
        } catch (Throwable $exception) {
            if ($thumbnailPath !== null) {
                Storage::disk('public')->delete($thumbnailPath);
            }

            throw $exception;
        }

        ActivityLogger::log('article.created', $article, [], 'Artikel dibuat: '.$article->title);

        return redirect()->route('admin.articles.edit', $article)->with('success', 'Artikel berhasil dibuat.');
    }

    public function edit(Article $article): View
    {
        return view('admin.articles.form', [
            'article' => $article,
            'categories' => ArticleCategory::query()->orderBy('name')->get(),
            'statuses' => ArticleStatus::cases(),
        ]);
    }

    public function update(
        SaveArticleRequest $request,
        Article $article,
        DeleteUnreferencedFile $deleteUnreferencedFile,
    ): RedirectResponse {
        $data = $request->safe()->except(['thumbnail', 'published_at']);
        $data['published_at'] = $request->input('status') === ArticleStatus::Published->value
            ? ($request->input('published_at') ?: ($article->published_at ?: now()))
            : null;

        $oldThumbnailPath = $article->thumbnail_path;
        $newThumbnailPath = null;

        if ($request->hasFile('thumbnail')) {
            $storedPath = $request->file('thumbnail')->store('articles', 'public');

            if (! is_string($storedPath)) {
                throw new RuntimeException('Gagal menyimpan thumbnail artikel.');
            }

            $newThumbnailPath = $storedPath;
            $data['thumbnail_path'] = $storedPath;
        }

        try {
            DB::transaction(function () use ($data, $article, $oldThumbnailPath, $deleteUnreferencedFile): void {
                if ($oldThumbnailPath !== null && $oldThumbnailPath !== ($data['thumbnail_path'] ?? null)) {
                    DB::afterCommit(fn () => $deleteUnreferencedFile->handle($oldThumbnailPath));
                }

                $article->update($data);
            });
        } catch (Throwable $exception) {
            if ($newThumbnailPath !== null) {
                Storage::disk('public')->delete($newThumbnailPath);
            }

            throw $exception;
        }

        ActivityLogger::log('article.updated', $article, [], 'Artikel diperbarui: '.$article->title);

        return redirect()->route('admin.articles.edit', $article)->with('success', 'Artikel berhasil diperbarui.');
    }

    public function destroy(Article $article, DeleteUnreferencedFile $deleteUnreferencedFile): RedirectResponse
    {
        $thumbnailPath = $article->thumbnail_path;

        DB::transaction(function () use ($article, $thumbnailPath, $deleteUnreferencedFile): void {
            ActivityLogger::log('article.deleted', $article, [], 'Artikel dihapus: '.$article->title);
            $article->delete();
            DB::afterCommit(fn () => $deleteUnreferencedFile->handle($thumbnailPath));
        });

        return redirect()->route('admin.articles.index')->with('success', 'Artikel berhasil dihapus.');
    }
}
