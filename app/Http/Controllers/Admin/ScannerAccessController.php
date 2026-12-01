<?php

namespace App\Http\Controllers\Admin;

use App\Models\ScannerAccess;
use App\Support\ActivityLogger;
use App\Support\CodeGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ScannerAccessController extends Controller
{
    public function index(): View
    {
        return view('admin.scanner-accesses.index', [
            'accesses' => ScannerAccess::query()
                ->with('event')
                ->latest()
                ->get()
                ->map(fn (ScannerAccess $access): ScannerAccess => $access->setAttribute('is_valid', $access->isValid())),
        ]);
    }

    public function store(): RedirectResponse
    {
        $lock = Cache::lock('scanner-access-global', 15);

        if (! $lock->block(5)) {
            return back()->with('error', 'Scanner sedang dibuat admin lain. Silakan coba beberapa saat lagi.');
        }

        $token = CodeGenerator::token();

        try {
            [$access, $rotated] = DB::transaction(function () use ($token): array {
                $globalAccesses = ScannerAccess::query()
                    ->whereNull('event_id')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->get();
                $access = $globalAccesses->first();

                foreach ($globalAccesses->skip(1) as $duplicateAccess) {
                    $duplicateAccess->forceFill(['revoked_at' => now()])->save();
                }

                if ($access instanceof ScannerAccess) {
                    $access->forceFill([
                        'label' => 'Scanner Semua Event',
                        'token_hash' => CodeGenerator::tokenHash($token),
                        'created_by' => auth()->id(),
                        'expires_at' => null,
                        'revoked_at' => null,
                        'last_used_at' => null,
                    ])->save();

                    return [$access, true];
                }

                return [ScannerAccess::query()->create([
                    'event_id' => null,
                    'label' => 'Scanner Semua Event',
                    'token_hash' => CodeGenerator::tokenHash($token),
                    'created_by' => auth()->id(),
                    'expires_at' => null,
                ]), false];
            });
        } finally {
            $lock->release();
        }

        ActivityLogger::log(
            $rotated ? 'scanner.rotated' : 'scanner.created',
            $access,
            ['scope' => 'all_events', 'expires_at' => null],
            ($rotated ? 'Token scanner global diganti: ' : 'Akses scanner global dibuat: ').$access->label,
        );

        return redirect()->route('scanner.show', $token);
    }

    public function show(ScannerAccess $access): View
    {
        return view('admin.scanner-accesses.show', [
            'access' => $access->load('event'),
            'token' => session()->pull('scanner_token'),
        ]);
    }

    public function destroy(ScannerAccess $access): RedirectResponse
    {
        $access->forceFill(['revoked_at' => now()])->save();

        ActivityLogger::log('scanner.revoked', $access, [], 'Akses scanner dicabut: '.$access->label);

        return back()->with('success', 'Akses scanner berhasil dicabut.');
    }

    public function activate(ScannerAccess $access): RedirectResponse
    {
        if ($access->expires_at !== null && ! $access->expires_at->isFuture()) {
            throw ValidationException::withMessages([
                'access' => 'Akses scanner yang sudah kedaluwarsa tidak dapat diaktifkan kembali. Buat akses scanner baru.',
            ]);
        }

        if ($access->revoked_at === null) {
            return back()->with('error', 'Akses scanner ini sudah aktif.');
        }

        $access->forceFill(['revoked_at' => null])->save();

        ActivityLogger::log('scanner.activated', $access, [], 'Akses scanner diaktifkan kembali: '.$access->label);

        return back()->with('success', 'Akses scanner berhasil diaktifkan kembali.');
    }
}
