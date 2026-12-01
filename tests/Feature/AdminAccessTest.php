<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('the admin gate allows only admin users', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $participant = User::factory()->create(['is_admin' => false]);

    expect(Gate::forUser($admin)->allows('admin'))->toBeTrue()
        ->and(Gate::forUser($participant)->allows('admin'))->toBeFalse();
});

test('guests are redirected to the login page', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('non admin users cannot open admin pages', function () {
    $this->actingAs(User::factory()->create(['is_admin' => false]));

    $this->get(route('admin.dashboard'))->assertForbidden();
});

test('admin users can open :route page', function (string $route) {
    $this->actingAs(User::factory()->create(['is_admin' => true]));

    $this->get(route($route))->assertOk();
})->with([
    'admin.dashboard',
    'admin.events.index',
    'admin.categories.index',
    'admin.registrations.index',
    'admin.tickets.index',
    'admin.scanner-accesses.index',
    'admin.attendances.index',
    'admin.certificates.index',
    'admin.reports.index',
    'admin.articles.index',
    'admin.faqs.index',
    'admin.galleries.index',
    'admin.settings.index',
    'admin.email-logs.index',
    'admin.activity-logs.index',
]);
