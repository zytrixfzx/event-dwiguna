<?php

use App\Models\ScannerAccess;
use App\Models\User;

test('admin can revoke and reactivate an unexpired scanner access', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $access = ScannerAccess::factory()->create([
        'expires_at' => now()->addDay(),
    ]);

    $this->actingAs($admin)
        ->from(route('admin.scanner-accesses.index'))
        ->delete(route('admin.scanner-accesses.destroy', $access))
        ->assertRedirect(route('admin.scanner-accesses.index'))
        ->assertSessionHas('success', 'Akses scanner berhasil dicabut.');

    expect($access->fresh()->isValid())->toBeFalse();

    $this->get(route('admin.scanner-accesses.index'))
        ->assertOk()
        ->assertSee('Aktifkan')
        ->assertDontSee('Cabut');

    $this->get(route('admin.scanner-accesses.show', $access))
        ->assertOk()
        ->assertSee('Aktifkan Kembali')
        ->assertDontSee('Cabut Akses');

    $this->from(route('admin.scanner-accesses.index'))
        ->post(route('admin.scanner-accesses.activate', $access))
        ->assertRedirect(route('admin.scanner-accesses.index'))
        ->assertSessionHas('success', 'Akses scanner berhasil diaktifkan kembali.');

    expect($access->fresh()->isValid())->toBeTrue();

    $this->get(route('admin.scanner-accesses.index'))
        ->assertOk()
        ->assertSee('Cabut')
        ->assertDontSee('Aktifkan');

    $this->get(route('admin.scanner-accesses.show', $access))
        ->assertOk()
        ->assertSee('Cabut Akses')
        ->assertDontSee('Aktifkan Kembali');
});

test('admin cannot reactivate an expired scanner access', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $access = ScannerAccess::factory()->revoked()->expired()->create();

    $this->actingAs($admin)
        ->from(route('admin.scanner-accesses.index'))
        ->post(route('admin.scanner-accesses.activate', $access))
        ->assertSessionHasErrors('access');

    expect($access->fresh()->revoked_at)->not->toBeNull();
});

test('admin can reactivate a global scanner access that has no expiry', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $access = ScannerAccess::factory()->revoked()->create([
        'event_id' => null,
        'expires_at' => null,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.scanner-accesses.activate', $access))
        ->assertRedirect()
        ->assertSessionHas('success', 'Akses scanner berhasil diaktifkan kembali.');

    expect($access->fresh()->isValid())->toBeTrue();
});

test('non admin cannot reactivate a scanner access', function () {
    $participant = User::factory()->create(['is_admin' => false]);
    $access = ScannerAccess::factory()->revoked()->create();

    $this->actingAs($participant)
        ->post(route('admin.scanner-accesses.activate', $access))
        ->assertForbidden();

    expect($access->fresh()->revoked_at)->not->toBeNull();
});
