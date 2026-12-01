<?php

use App\Models\User;
use App\Models\WebsiteSetting;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

it('creates the configured admin without reseeding website content', function () {
    config([
        'app.admin_name' => 'Administrator Test',
        'app.admin_email' => 'first-admin@example.test',
        'app.admin_password' => 'a-strong-test-password',
    ]);
    $setting = WebsiteSetting::factory()->create([
        'key' => 'tagline',
        'value' => 'Tagline yang sudah dikustomisasi',
    ]);

    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'first-admin@example.test')->firstOrFail();

    $this->assertModelExists($admin);

    expect($admin->is_admin)->toBeTrue()
        ->and($admin->name)->toBe('Administrator Test')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('a-strong-test-password', $admin->password))->toBeTrue()
        ->and($setting->fresh()->value)->toBe('Tagline yang sudah dikustomisasi');

    $this->assertDatabaseCount('event_categories', 0);
    $this->assertDatabaseCount('faqs', 0);
});

it('requires credentials before creating the first admin', function () {
    config([
        'app.admin_name' => 'Administrator',
        'app.admin_email' => '',
        'app.admin_password' => '',
    ]);

    expect(fn () => $this->seed(AdminUserSeeder::class))
        ->toThrow(RuntimeException::class, 'Isi ADMIN_EMAIL dan ADMIN_PASSWORD');

    $this->assertDatabaseCount('users', 0);
});

it('creates the explicitly configured admin even when another admin already exists', function () {
    $previousAdmin = User::factory()->create(['is_admin' => true]);
    config([
        'app.admin_name' => 'Configured Administrator',
        'app.admin_email' => 'configured-admin@example.test',
        'app.admin_password' => 'another-strong-test-password',
    ]);

    $this->seed(AdminUserSeeder::class);

    $configuredAdmin = User::query()->where('email', 'configured-admin@example.test')->firstOrFail();

    expect($configuredAdmin->is_admin)->toBeTrue()
        ->and($configuredAdmin->name)->toBe('Configured Administrator')
        ->and(Hash::check('another-strong-test-password', $configuredAdmin->password))->toBeTrue()
        ->and($previousAdmin->fresh()->is_admin)->toBeTrue();
});
