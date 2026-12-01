<?php

namespace App\Http\Controllers;

use App\Mail\ContactMail;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class ContactController extends Controller
{
    public function index(): View
    {
        return view('public.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $recipient = Settings::get('school_email', 'info@dwiguna.test');

        try {
            Mail::to($recipient)->send(new ContactMail($data));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Pesan belum dapat dikirim. Silakan coba lagi atau hubungi kami langsung.')
                ->withInput();
        }

        return back()->with('success', 'Terima kasih! Pesan Anda sudah dikirim.');
    }
}
