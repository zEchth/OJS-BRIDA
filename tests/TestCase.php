<?php

namespace Tests;

use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Ketujuh peran (RoleSlug) selalu tersedia di setiap tes yang memakai RefreshDatabase. */
    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    /**
     * Login sungguhan menyimpan hash password pengguna baru di sesi (dibaca middleware auth.session),
     * sedangkan actingAs tidak. Saat satu tes berganti pengguna, hash pengguna sebelumnya dibuang
     * supaya sesi itu tidak dianggap dibuka dengan password lama.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($this->app->bound('session')) {
            $this->app['session']->forget('password_hash_'.($guard ?? $this->app['auth']->getDefaultDriver()));
        }

        return parent::actingAs($user, $guard);
    }
}
