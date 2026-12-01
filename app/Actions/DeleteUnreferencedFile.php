<?php

namespace App\Actions;

use App\Models\Article;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventGallery;
use App\Models\EventSpeaker;
use App\Models\Gallery;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Storage;

final class DeleteUnreferencedFile
{
    public function handle(?string $path): void
    {
        if ($path === null || $path === '' || $this->isReferenced($path)) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * @param  array<int, string|null>  $paths
     */
    public function handleMany(array $paths): void
    {
        $uniquePaths = array_unique(array_filter(
            $paths,
            static fn (mixed $path): bool => is_string($path) && $path !== '',
        ));

        foreach ($uniquePaths as $path) {
            $this->handle($path);
        }
    }

    private function isReferenced(string $path): bool
    {
        return Event::query()->where('poster_path', $path)->exists()
            || EventSpeaker::query()->where('photo_path', $path)->exists()
            || EventGallery::query()->where('path', $path)->exists()
            || Gallery::query()->where('path', $path)->exists()
            || Certificate::query()->where('pdf_path', $path)->exists()
            || Article::query()->where('thumbnail_path', $path)->exists()
            || WebsiteSetting::query()->where('value', $path)->exists();
    }
}
