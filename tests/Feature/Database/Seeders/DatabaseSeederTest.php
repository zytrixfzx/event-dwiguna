<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('creates the configured admin with administrator access', function () {
    config([
        'app.admin_email' => 'admin@example.test',
        'app.admin_password' => 'test-admin-password',
    ]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();

    expect($admin->is_admin)->toBeTrue()
        ->and(Hash::check('test-admin-password', $admin->password))->toBeTrue();
});
