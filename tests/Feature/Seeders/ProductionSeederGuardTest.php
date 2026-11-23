<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    app()->detectEnvironment(fn (): string => 'production');
});

it('menolak menjalankan seeder demo di produksi dan tidak membuat akun uji', function () {
    expect(fn () => app(DatabaseSeeder::class)->setContainer(app())->__invoke())
        ->toThrow(RuntimeException::class, 'php artisan db:seed --class=RoleSeeder --force');

    expect(User::where('email', 'admin@ojs.test')->exists())->toBeFalse();
});

it('tetap mengizinkan RoleSeeder di produksi', function () {
    Role::query()->delete();

    app(RoleSeeder::class)->setContainer(app())->__invoke();

    expect(Role::count())->toBeGreaterThan(0)
        ->and(User::count())->toBe(0);
});
