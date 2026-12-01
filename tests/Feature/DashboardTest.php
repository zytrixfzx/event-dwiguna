<?php

use App\Enums\EventPaymentMode;
use App\Enums\RegistrationStatus;
use App\Enums\ScanMode;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\ScannerAccess;
use App\Models\Ticket;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('non admin users are forbidden from the admin dashboard', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user);

    $this->get(route('admin.dashboard'))->assertForbidden();
});

test('admin users can visit the admin dashboard', function () {
    $user = User::factory()->create(['is_admin' => true]);
    $this->actingAs($user);

    $this->get(route('admin.dashboard'))->assertOk();
});

test('dashboard statistics reflect event, registration, ticket, and scanner data', function () {
    $event = Event::factory()->create(['payment_mode' => EventPaymentMode::Free]);
    $confirmed = Registration::factory()->for($event)->create([
        'status' => RegistrationStatus::Confirmed,
    ]);
    $ticket = Ticket::factory()->for($confirmed)->create(['event_id' => $event->getKey()]);
    Attendance::factory()->for($event)->for($ticket)->create(['mode' => ScanMode::CheckIn]);
    ScannerAccess::factory()->for($event)->create();
    ScannerAccess::factory()->create([
        'event_id' => null,
        'expires_at' => null,
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('stats', fn (array $stats): bool => $stats['totalEvents'] === 1
            && $stats['totalParticipants'] === 1
            && $stats['totalTicketsSold'] === 1
            && $stats['checkIns'] === 1
            && $stats['activeScannerAccesses'] === 2)
        ->assertViewHas('recentRegistrations', fn ($registrations): bool => $registrations->contains('id', $confirmed->getKey()))
        ->assertSeeText('Pendaftaran')
        ->assertSeeText('Akses Scanner')
        ->assertDontSee('Pendapatan Simulasi')
        ->assertDontSee('Transaksi Terbaru')
        ->assertDontSee('Pembayaran Demo')
        ->assertDontSee('Sertifikat')
        ->assertDontSee('Laporan');
});

test('the dashboard shortcut redirects admins to the admin dashboard', function () {
    $user = User::factory()->create(['is_admin' => true]);
    $this->actingAs($user);

    $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
});
