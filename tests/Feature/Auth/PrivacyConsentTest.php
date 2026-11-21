<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\SitePage;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->policy = SitePage::where('slug', SitePage::PRIVACY)->firstOrFail();
});

/** Mengaktifkan Kebijakan Privasi dengan tanggal berlaku tertentu. */
function activatePrivacyPolicy(SitePage $policy, string $effectiveAt = '2026-11-01 00:00:00'): void
{
    $policy->update(['is_active' => true, 'content' => '<p>Isi kebijakan privasi uji.</p>', 'effective_at' => $effectiveAt]);
}

function registrationPayload(array $extra = []): array
{
    return $extra + [
        'name'                  => 'Pendaftar Baru',
        'email'                 => 'baru@example.test',
        'password'              => 'rahasia-panjang',
        'password_confirmation' => 'rahasia-panjang',
    ];
}

describe('sebelum kebijakan diaktifkan', function () {
    it('menyediakan draf kebijakan yang nonaktif dari migration', function () {
        expect($this->policy->is_active)->toBeFalse()
            ->and($this->policy->effective_at)->toBeNull()
            ->and($this->policy->content)->toContain('DRAF');
    });

    it('tidak meminta persetujuan saat registrasi maupun bagi pengguna lama', function () {
        $this->get(route('register'))->assertDontSee('name="privacy"', false);
        $this->post(route('register.store'), registrationPayload())->assertSessionHasNoErrors();

        expect(User::where('email', 'baru@example.test')->value('privacy_accepted_at'))->toBeNull();

        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
    });

    it('tidak menampilkan draf di halaman publik maupun tautan footer', function () {
        $this->get(route('site.privacy'))->assertOk()->assertDontSee('DRAF')->assertSee('Halaman ini belum diisi');
        $this->get(route('home'))->assertDontSee(route('site.privacy'));
    });
});

describe('registrasi', function () {
    beforeEach(fn () => activatePrivacyPolicy($this->policy));

    it('menampilkan centang persetujuan dengan tautan kebijakan', function () {
        $this->get(route('register'))
            ->assertSee('name="privacy"', false)
            ->assertSee(route('site.privacy'));
    });

    it('menolak pendaftaran tanpa persetujuan', function () {
        $this->post(route('register.store'), registrationPayload())->assertSessionHasErrors('privacy');

        expect(User::where('email', 'baru@example.test')->exists())->toBeFalse();
    });

    it('mencatat waktu persetujuan saat mendaftar', function () {
        Carbon::setTestNow('2026-11-18 10:00:00');

        $this->post(route('register.store'), registrationPayload(['privacy' => '1']))->assertRedirect(route('verification.notice'));

        $registered = User::where('email', 'baru@example.test')->first();

        expect($registered->privacy_accepted_at->toDateTimeString())->toBe('2026-11-18 10:00:00');

        // Setelah email diverifikasi, persetujuan saat mendaftar sudah cukup untuk membuka dasbor
        $registered->markEmailAsVerified();

        $this->actingAs($registered)->get(route('dashboard'))->assertOk();

        Carbon::setTestNow();
    });
});

describe('pengguna lama', function () {
    beforeEach(function () {
        activatePrivacyPolicy($this->policy);
        $this->journal = Journal::factory()->create();
        $this->user    = userWithRole(RoleSlug::Reviewer, $this->journal);
    });

    it('diarahkan ke halaman persetujuan dari area mana pun lalu kembali ke tujuan semula', function () {
        $target = route('journal.review.index', $this->journal);

        $this->actingAs($this->user)->get($target)->assertRedirect(route('privacy.consent'));

        $this->actingAs($this->user)->get(route('privacy.consent'))
            ->assertOk()
            ->assertSee('Isi kebijakan privasi uji.')
            ->assertSee('Tidak setuju, keluar');

        $this->actingAs($this->user)->post(route('privacy.consent.store'), ['privacy' => '1'])->assertRedirect($target);

        expect($this->user->fresh()->privacy_accepted_at)->not->toBeNull();
        $this->actingAs($this->user)->get($target)->assertOk();
    });

    it('menolak tanpa centang dan tetap menahan akses', function () {
        $this->actingAs($this->user)->post(route('privacy.consent.store'), [])->assertSessionHasErrors('privacy');

        expect($this->user->fresh()->privacy_accepted_at)->toBeNull();
        $this->actingAs($this->user)->get(route('dashboard'))->assertRedirect(route('privacy.consent'));
    });

    it('tetap bisa keluar tanpa menyetujui', function () {
        $this->actingAs($this->user)->post(route('logout'))->assertRedirect();

        $this->assertGuest();
    });

    it('menolak permintaan JSON dengan 403 alih-alih mengalihkan', function () {
        $this->actingAs($this->user)->getJson(route('notifications.index'))->assertForbidden();
    });

    it('mengalihkan pengguna yang sudah menyetujui dari halaman persetujuan', function () {
        $this->user->forceFill(['privacy_accepted_at' => '2026-11-02 00:00:00'])->save();

        $this->actingAs($this->user)->get(route('privacy.consent'))->assertRedirect(route('dashboard'));
    });
});

describe('pengelolaan oleh Admin Sistem', function () {
    beforeEach(function () {
        $this->sysAdmin = userWithRole(RoleSlug::SystemAdmin);
        $this->sysAdmin->forceFill(['privacy_accepted_at' => '2026-11-18 08:00:00'])->save();
        $this->url = route('admin.site-pages.update', $this->policy);
    });

    it('memberlakukan kebijakan saat pertama diaktifkan', function () {
        Carbon::setTestNow('2026-11-18 09:00:00');

        $this->actingAs($this->sysAdmin)
            ->put($this->url, ['title' => 'Kebijakan Privasi', 'content' => '<p>Kebijakan final.</p>', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        expect($this->policy->fresh()->effective_at->toDateTimeString())->toBe('2026-11-18 09:00:00');
        $this->get(route('site.privacy'))->assertSee('Kebijakan final.')->assertSee('Berlaku sejak 18 November 2026');
        $this->get(route('home'))->assertSee(route('site.privacy'));

        Carbon::setTestNow();
    });

    it('tidak mengubah tanggal berlaku untuk perbaikan kecil', function () {
        activatePrivacyPolicy($this->policy);

        $this->actingAs($this->sysAdmin)
            ->put($this->url, ['title' => 'Kebijakan Privasi', 'content' => '<p>Salah ketik diperbaiki.</p>', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        expect($this->policy->fresh()->effective_at->toDateTimeString())->toBe('2026-11-01 00:00:00');
    });

    it('meminta semua pengguna menyetujui ulang bila diminta', function () {
        activatePrivacyPolicy($this->policy);
        $member = User::factory()->create(['privacy_accepted_at' => '2026-11-05 00:00:00']);
        $this->actingAs($member)->get(route('dashboard'))->assertOk();

        Carbon::setTestNow('2026-11-20 09:00:00');

        $this->actingAs($this->sysAdmin)
            ->put($this->url, ['title' => 'Kebijakan Privasi', 'content' => '<p>Penerima data baru.</p>', 'is_active' => '1', 'require_reacceptance' => '1'])
            ->assertSessionHasNoErrors();

        expect($this->policy->fresh()->effective_at->toDateTimeString())->toBe('2026-11-20 09:00:00');

        $this->actingAs($member)->get(route('dashboard'))->assertRedirect(route('privacy.consent'));
        $this->actingAs($member)->get(route('privacy.consent'))->assertSee('telah diperbarui');

        Carbon::setTestNow();
    });

    it('menampilkan tanggal berlaku dan jumlah pengguna yang sudah menyetujui', function () {
        activatePrivacyPolicy($this->policy);

        $this->actingAs($this->sysAdmin)->get(route('admin.site-pages.show', $this->policy))
            ->assertOk()
            ->assertSee('Berlaku sejak')
            ->assertSee('1 dari 1 pengguna')
            ->assertSee('name="require_reacceptance"', false);
    });
});
