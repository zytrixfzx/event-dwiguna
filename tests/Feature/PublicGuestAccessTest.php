<?php

use App\Models\Event;
use App\Models\ScannerAccess;
use App\Models\User;
use App\Support\CodeGenerator;

test('public routes are accessible to guests', function (string $url) {
    $this->get($url)->assertOk();
})->with([
    '/',
    '/events',
    '/event',
    '/kalender',
    '/informasi',
    '/tentang',
    '/kontak',
    '/cek-tiket',
]);

test('guest can open event detail and registration by slug', function () {
    $event = Event::factory()->create(['slug' => 'open-event']);

    $this->get('/events/open-event')->assertOk();
    $this->get('/register-event/open-event')->assertOk();
    $this->get(route('events.show.slug', $event))->assertOk();
    $this->get(route('registration.create.slug', $event))->assertOk();
});

test('guest is not redirected from homepage to login', function () {
    $this->get('/')->assertOk()->assertDontSee('redirect', false);
    $this->get('/')->assertHeaderMissing('Location');
});

test('guests do not have a public account registration flow', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('Daftar akun');

    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});

test('admin dashboard still requires authentication and admin role', function () {
    $this->get('/admin/dashboard')->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get('/admin/dashboard')
        ->assertForbidden();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get('/admin/dashboard')
        ->assertOk();
});

test('scan access route works for valid token', function () {
    $event = Event::factory()->create();
    $token = CodeGenerator::token();

    ScannerAccess::factory()->for($event)->create([
        'token_hash' => CodeGenerator::tokenHash($token),
    ]);

    $this->get('/scan/'.$token)->assertOk()->assertSee($event->title);
});
