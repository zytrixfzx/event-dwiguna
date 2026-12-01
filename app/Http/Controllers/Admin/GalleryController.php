<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteUnreferencedFile;
use App\Models\Event;
use App\Models\Gallery;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class GalleryController extends Controller
{
    public function index(): View
    {
        return view('admin.galleries.index', [
            'galleries' => Gallery::query()->with('event')->orderBy('sort_order')->latest()->paginate(20),
            'events' => Event::query()->orderBy('starts_at', 'desc')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'event_id' => ['nullable', 'exists:events,id'],
            'caption' => ['nullable', 'string', 'max:255'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $storedPath = $request->file('image')->store('gallery', 'public');

        if (! is_string($storedPath)) {
            throw new RuntimeException('Gagal menyimpan foto galeri.');
        }

        $imagePath = $storedPath;
        $data['path'] = $storedPath;
        $data['sort_order'] ??= 0;

        try {
            $gallery = DB::transaction(fn (): Gallery => Gallery::query()->create($data));
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($imagePath);

            throw $exception;
        }

        ActivityLogger::log('gallery.created', $gallery, [], 'Foto galeri ditambahkan: '.$gallery->title);

        return back()->with('success', 'Foto berhasil ditambahkan ke galeri.');
    }

    public function update(
        Request $request,
        Gallery $gallery,
        DeleteUnreferencedFile $deleteUnreferencedFile,
    ): RedirectResponse {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'event_id' => ['nullable', 'exists:events,id'],
            'caption' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $oldImagePath = $gallery->path;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $storedPath = $request->file('image')->store('gallery', 'public');

            if (! is_string($storedPath)) {
                throw new RuntimeException('Gagal menyimpan foto galeri.');
            }

            $newImagePath = $storedPath;
            $data['path'] = $storedPath;
        }

        try {
            DB::transaction(function () use ($data, $gallery, $oldImagePath, $deleteUnreferencedFile): void {
                if ($oldImagePath !== ($data['path'] ?? $oldImagePath)) {
                    DB::afterCommit(fn () => $deleteUnreferencedFile->handle($oldImagePath));
                }

                $gallery->update($data);
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        ActivityLogger::log('gallery.updated', $gallery, [], 'Foto galeri diperbarui: '.$gallery->title);

        return back()->with('success', 'Foto galeri berhasil diperbarui.');
    }

    public function destroy(Gallery $gallery, DeleteUnreferencedFile $deleteUnreferencedFile): RedirectResponse
    {
        $imagePath = $gallery->path;

        DB::transaction(function () use ($gallery, $imagePath, $deleteUnreferencedFile): void {
            ActivityLogger::log('gallery.deleted', $gallery, [], 'Foto galeri dihapus: '.$gallery->title);
            $gallery->delete();
            DB::afterCommit(fn () => $deleteUnreferencedFile->handle($imagePath));
        });

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }
}
