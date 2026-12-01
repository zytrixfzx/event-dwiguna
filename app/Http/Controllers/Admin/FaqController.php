<?php

namespace App\Http\Controllers\Admin;

use App\Models\Faq;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class FaqController extends Controller
{
    public function index(): View
    {
        return view('admin.faqs.index', [
            'faqs' => Faq::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $faq = Faq::query()->create($data + ['sort_order' => $data['sort_order'] ?? 0]);
        ActivityLogger::log('faq.created', $faq, [], 'FAQ dibuat: '.$faq->question);

        return back()->with('success', 'FAQ berhasil ditambahkan.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $faq->update($data);
        ActivityLogger::log('faq.updated', $faq, [], 'FAQ diperbarui: '.$faq->question);

        return back()->with('success', 'FAQ berhasil diperbarui.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        ActivityLogger::log('faq.deleted', $faq, [], 'FAQ dihapus: '.$faq->question);
        $faq->delete();

        return back()->with('success', 'FAQ berhasil dihapus.');
    }
}
