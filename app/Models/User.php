<?php

// User.php

namespace App\Models;

use App\Enums\RoleSlug;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Akun daftar sendiri wajib memverifikasi email sebelum memakai area login (middleware "verified"). */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'pending_email',
        'email_verified_at',
        'privacy_accepted_at',
        'password',
        'affiliation',
        'country',
        'bio',
        'orcid',
        'interests',
        'photo_path',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'   => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'last_login_at'       => 'datetime',
            'password'            => 'hashed',
            'is_active'           => 'boolean',
        ];
    }

    /** Cache penugasan peran selama satu request. */
    protected ?Collection $assignmentCache = null;

    /**
     * URL foto profil, atau null bila belum ada. Hanya untuk pengguna yang sedang login:
     * rute settings.photo selalu melayani foto akun yang login, bukan akun tempat method ini dipanggil.
     */
    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return route('settings.photo').'?v='.($this->updated_at?->timestamp ?? 0);
    }

    public function initial(): string
    {
        return Str::upper(Str::substr(trim($this->name), 0, 1));
    }

    /**
     * Bidang keahlian sebagai daftar: isian dipisah koma, tanpa butir kosong atau kembar, paling banyak 12.
     *
     * @return list<string>
     */
    public function interestTags(): array
    {
        return collect(explode(',', (string) $this->interests))
            ->map(fn (string $tag) => trim($tag))
            ->filter()
            ->unique()
            ->take(12)
            ->values()
            ->all();
    }

    /** Keikutsertaan sebagai penulis (kontributor berakun) pada naskah. */
    public function contributions(): HasMany
    {
        return $this->hasMany(SubmissionAuthor::class);
    }

    public function journalRoles(): HasMany
    {
        return $this->hasMany(UserJournalRole::class);
    }

    /** Notifikasi in-app (tabel user_notifications milik aplikasi, bukan bawaan Laravel). */
    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    /** Semua penugasan peran yang berstatus active. */
    public function activeAssignments(): Collection
    {
        return $this->assignmentCache ??= $this->journalRoles()
            ->with(['role', 'journal'])
            ->where('status', 'active')
            ->get();
    }

    /**
     * Apakah user punya salah satu peran yang diminta?
     * - Peran scope "system" (Admin Sistem) berlaku global.
     * - Peran lain hanya berlaku bila cocok dengan jurnal yang sedang dibuka.
     *
     * @param  array<RoleSlug>  $roles
     */
    public function hasAnyRole(array $roles, ?Journal $journal = null): bool
    {
        $wanted = array_map(fn (RoleSlug $r) => $r->value, $roles);

        return $this->activeAssignments()->contains(function ($assignment) use ($wanted, $journal) {
            if (! in_array($assignment->role->slug, $wanted, true)) {
                return false;
            }

            if ($assignment->role->scope === 'system') {
                return true;
            }

            return $journal !== null && $assignment->journal_id === $journal->id;
        });
    }

    /** Pengguna belum menyetujui Kebijakan Privasi yang sedang berlaku (versi terbaru menurut tanggal berlakunya). */
    public function needsPrivacyConsent(?SitePage $policy = null): bool
    {
        $policy ??= SitePage::activePrivacyPolicy();

        return $policy !== null && ($this->privacy_accepted_at === null || $this->privacy_accepted_at->lt($policy->effective_at));
    }

    public function hasRole(RoleSlug $role, ?Journal $journal = null): bool
    {
        return $this->hasAnyRole([$role], $journal);
    }
}
