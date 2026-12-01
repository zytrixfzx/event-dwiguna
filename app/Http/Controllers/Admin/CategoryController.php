<?php

namespace App\Http\Controllers\Admin;

use App\Models\EventCategory;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => EventCategory::query()->withCount('events')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new EventCategory(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('event_categories', 'slug')],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['required', 'string', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        $data['slug'] ??= Str::slug($data['name']);
        $category = EventCategory::query()->create($data);
        ActivityLogger::log('category.created', $category, [], 'Kategori dibuat: '.$category->name);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(EventCategory $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(Request $request, EventCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('event_categories', 'slug')->ignore($category->getKey())],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['required', 'string', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        $category->update($data);
        ActivityLogger::log('category.updated', $category, [], 'Kategori diperbarui: '.$category->name);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(EventCategory $category): RedirectResponse
    {
        ActivityLogger::log('category.deleted', $category, [], 'Kategori dihapus: '.$category->name);
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
