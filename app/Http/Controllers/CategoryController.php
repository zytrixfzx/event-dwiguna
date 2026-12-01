<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Contracts\View\View;

final class CategoryController extends Controller
{
    public function index(): View
    {
        return view('public.categories.index', [
            'categories' => EventCategory::query()
                ->where('is_active', true)
                ->withCount(['events' => fn ($query) => $query->visible()])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function show(EventCategory $category): View
    {
        return view('public.categories.show', [
            'category' => $category,
            'events' => Event::query()
                ->visible()
                ->whereBelongsTo($category, 'category')
                ->with('category')
                ->orderByDesc('starts_at')
                ->paginate(9),
        ]);
    }
}
