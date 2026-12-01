<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteUnreferencedFile;
use App\Models\WebsiteSetting;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class SettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'settings' => WebsiteSetting::query()->orderBy('group')->orderBy('key')->get()->groupBy('group'),
        ]);
    }

    public function update(Request $request, DeleteUnreferencedFile $deleteUnreferencedFile): RedirectResponse
    {
        $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:5000'],
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $newHeroPath = null;

        if ($request->hasFile('hero_image')) {
            $storedPath = $request->file('hero_image')->store('branding', 'public');

            if (! is_string($storedPath)) {
                throw new RuntimeException('Gagal menyimpan gambar hero.');
            }

            $newHeroPath = $storedPath;
        }

        try {
            DB::transaction(function () use ($request, $newHeroPath, $deleteUnreferencedFile): void {
                foreach ($request->input('settings', []) as $key => $value) {
                    /** @var WebsiteSetting|null $setting */
                    $setting = WebsiteSetting::query()->where('key', $key)->first();

                    if ($setting) {
                        Settings::set($key, $value, $setting->group, $setting->type);
                    }
                }

                if ($newHeroPath !== null) {
                    $oldHeroPath = Settings::get('hero_image');

                    if (is_string($oldHeroPath) && $oldHeroPath !== '' && $oldHeroPath !== $newHeroPath) {
                        DB::afterCommit(fn () => $deleteUnreferencedFile->handle($oldHeroPath));
                    }

                    Settings::set('hero_image', $newHeroPath, 'branding', 'image');
                }
            });
        } catch (Throwable $exception) {
            if ($newHeroPath !== null) {
                Storage::disk('public')->delete($newHeroPath);
            }

            throw $exception;
        }

        ActivityLogger::log('settings.updated', null, [], 'Pengaturan website diperbarui.');
        Settings::flush();

        return back()->with('success', 'Pengaturan website berhasil disimpan.');
    }
}
