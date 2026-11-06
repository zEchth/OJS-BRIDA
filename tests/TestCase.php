<?php

namespace Tests;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Ketujuh peran (RoleSlug) selalu tersedia di setiap tes yang memakai RefreshDatabase. */
    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;
}
