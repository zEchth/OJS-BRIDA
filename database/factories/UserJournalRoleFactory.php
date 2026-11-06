<?php

namespace Database\Factories;

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Models\UserJournalRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Penugasan peran. Tabel roles harus sudah di-seed (RoleSeeder).
 * Default: Author aktif di jurnal baru. Pakai ->role() untuk peran lain.
 *
 * @extends Factory<UserJournalRole>
 */
class UserJournalRoleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'journal_id'  => Journal::factory(),
            'role_id'     => fn () => Role::where('slug', RoleSlug::Author->value)->value('id'),
            'status'      => 'active',
            'assigned_by' => null,
            'assigned_at' => now(),
        ];
    }

    /** Peran tertentu. Peran system (Admin Sistem) otomatis tanpa jurnal. */
    public function role(RoleSlug $role): static
    {
        $state = ['role_id' => fn () => Role::where('slug', $role->value)->value('id')];

        if ($role->isSystem()) {
            $state['journal_id'] = null;
        }

        return $this->state($state);
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }

    public function inactive(): static
    {
        return $this->state(['status' => 'inactive']);
    }
}
