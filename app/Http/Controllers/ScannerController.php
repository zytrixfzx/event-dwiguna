<?php

namespace App\Http\Controllers;

use App\Actions\ScanTicket;
use App\Enums\ScanMode;
use App\Models\ScannerAccess;
use App\Support\CodeGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

final class ScannerController extends Controller
{
    public function show(Request $request, string $token): Response|View
    {
        $access = ScannerAccess::query()
            ->with('event')
            ->where('token_hash', CodeGenerator::tokenHash($token))
            ->first();

        if (! $access instanceof ScannerAccess || ! $access->isValid()) {
            return response()->view('scanner.unavailable', [], 404);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'scanner_access_id' => $access->getKey(),
            'scanner_token_hash' => $access->event_id === null ? $access->token_hash : null,
        ]);

        return view('scanner.index', ['access' => $access]);
    }

    public function scan(Request $request, ScanTicket $action): JsonResponse
    {
        $access = $this->authorizeAccess();
        $this->throttleAccess($access);

        $validated = $request->validate([
            'payload' => ['required', 'string', 'max:200'],
            'mode' => ['sometimes', Rule::in([
                ScanMode::CheckIn->value,
                ScanMode::CheckOut->value,
            ])],
        ]);

        $result = $action->handle(
            $access,
            (string) $validated['payload'],
            ScanMode::from($validated['mode'] ?? ScanMode::CheckIn->value),
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    private function authorizeAccess(): ScannerAccess
    {
        /** @var ScannerAccess $access */
        $access = ScannerAccess::query()
            ->with('event')
            ->findOrFail(session('scanner_access_id'));

        abort_unless($access->isValid(), 404, 'Link scanner tidak aktif.');

        if ($access->event_id === null) {
            abort_unless(
                hash_equals($access->token_hash, (string) session('scanner_token_hash')),
                404,
                'Link scanner tidak aktif.',
            );
        }

        return $access;
    }

    private function throttleAccess(ScannerAccess $access): void
    {
        $key = 'scanner-access:'.$access->getKey();

        if (RateLimiter::tooManyAttempts($key, 60)) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Terlalu banyak percobaan pada akses scanner ini. Tunggu beberapa saat.',
            ], 429));
        }

        RateLimiter::hit($key, 60);
    }
}
