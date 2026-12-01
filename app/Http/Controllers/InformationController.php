<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Contracts\View\View;

final class InformationController extends Controller
{
    public function index(): View
    {
        return view('public.information', [
            'faqs' => Faq::query()->active()->orderBy('sort_order')->get(),
        ]);
    }
}
