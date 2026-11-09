<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\JournalAccreditation;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['name' => 'Jurnal Uji Akreditasi']);
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->url     = route('journal.manage.settings.update', $this->journal);
});

function accreditationPayload(Journal $journal, array $extra = []): array
{
    return $extra + [
        'name'                      => $journal->name,
        'contact_email'             => 'redaksi@example.test',
        'access_policy'             => 'open_access',
        'review_type'               => 'double_blind',
        'accreditation_rank'        => '2',
        'accreditation_sk'          => 'SK-123/E5/2025',
        'accreditation_valid_from'  => today()->subMonth()->toDateString(),
        'accreditation_valid_until' => today()->addYears(3)->toDateString(),
        'accreditation_sinta_url'   => 'https://sinta.kemdiktisaintek.go.id/journals/profile/1234',
    ];
}

describe('menyimpan akreditasi', function () {
    it('menyimpan peringkat, SK, masa berlaku, dan tautan SINTA dari Atur Jurnal', function () {
        $this->actingAs($this->admin)->put($this->url, accreditationPayload($this->journal))->assertSessionHasNoErrors();

        $row = $this->journal->accreditations()->sole();

        expect($row->rank)->toBe(2)
            ->and($row->sk_number)->toBe('SK-123/E5/2025')
            ->and($row->sinta_url)->toContain('sinta.kemdiktisaintek.go.id')
            ->and($this->journal->fresh()->accreditation)->toBe('SINTA 2');
    });

    it('memuat isian tersimpan kembali ke form', function () {
        $this->actingAs($this->admin)->put($this->url, accreditationPayload($this->journal));

        $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))
            ->assertOk()
            ->assertSee('SK-123/E5/2025')
            ->assertSee('name="accreditation_valid_until"', false);
    });

    it('menolak isian yang tidak lengkap atau tidak sah', function (array $override, string $field) {
        $this->actingAs($this->admin)->put($this->url, accreditationPayload($this->journal, $override))->assertSessionHasErrors($field);

        expect($this->journal->accreditations()->count())->toBe(0);
    })->with([
        'peringkat di luar 1-6'       => [['accreditation_rank' => '7'], 'accreditation_rank'],
        'peringkat tanpa nomor SK'    => [['accreditation_sk' => null], 'accreditation_sk'],
        'peringkat tanpa tgl akhir'   => [['accreditation_valid_until' => null], 'accreditation_valid_until'],
        'tgl akhir sebelum tgl mulai' => [['accreditation_valid_from' => '2026-01-10', 'accreditation_valid_until' => '2026-01-01'], 'accreditation_valid_until'],
        'tautan bukan SINTA'          => [['accreditation_sinta_url' => 'https://contoh.com/jurnal'], 'accreditation_sinta_url'],
        'tautan tanpa https'          => [['accreditation_sinta_url' => 'http://sinta.kemdiktisaintek.go.id/x'], 'accreditation_sinta_url'],
    ]);

    it('membolehkan peringkat kosong tanpa isian lain', function () {
        $this->actingAs($this->admin)->put($this->url, [
            'name'        => $this->journal->name, 'contact_email' => 'redaksi@example.test', 'access_policy' => 'open_access',
            'review_type' => 'double_blind', 'accreditation_rank' => '',
        ])->assertSessionHasNoErrors();

        expect($this->journal->accreditations()->count())->toBe(0);
    });
});

describe('riwayat', function () {
    it('memperbarui catatan yang sama bila peringkat dan nomor SK tidak berubah', function () {
        $this->actingAs($this->admin)->put($this->url, accreditationPayload($this->journal));
        $this->actingAs($this->admin)->put($this->url, accreditationPayload($this->journal, ['accreditation_valid_until' => today()->addYears(5)->toDateString()]));

        expect($this->journal->accreditations()->count())->toBe(1)
            ->and($this->journal->accreditations()->first()->valid_until->toDateString())->toBe(today()->addYears(5)->toDateString());
    });

    it('menambah baris baru dan menjaga yang lama bila peringkat atau SK berubah', function () {
        $this->actingAs($this->admin)->put($this->url, accreditationPayload($this->journal));
        $this->actingAs($this->admin)->put($this->url, accreditationPayload($this->journal, ['accreditation_rank' => '1', 'accreditation_sk' => 'SK-BARU/2026']));

        expect($this->journal->accreditations()->count())->toBe(2)
            ->and($this->journal->fresh()->accreditation)->toBe('SINTA 1');
    });

    it('menghapus catatan terbaru saat peringkat dikosongkan', function () {
        JournalAccreditation::factory()->for($this->journal)->rank(3)->create();

        $this->actingAs($this->admin)->put($this->url, accreditationPayload($this->journal, ['accreditation_rank' => '']))->assertSessionHasNoErrors();

        expect($this->journal->accreditations()->count())->toBe(0)
            ->and($this->journal->fresh()->accreditation)->toBeNull();
    });

    it('tidak menyentuh akreditasi bila isian tidak dikirim', function () {
        JournalAccreditation::factory()->for($this->journal)->rank(3)->create();

        $this->actingAs($this->admin)->put($this->url, [
            'name' => $this->journal->name, 'contact_email' => 'redaksi@example.test', 'access_policy' => 'open_access', 'review_type' => 'double_blind',
        ])->assertSessionHasNoErrors();

        expect($this->journal->accreditations()->count())->toBe(1);
    });
});

describe('masa berlaku', function () {
    it('hanya menganggap akreditasi yang sedang berlaku', function () {
        $expired = Journal::factory()->create();
        JournalAccreditation::factory()->for($expired)->expired()->create();
        $future = Journal::factory()->create();
        JournalAccreditation::factory()->for($future)->create(['valid_from' => today()->addDay()]);
        $open = Journal::factory()->create();
        JournalAccreditation::factory()->for($open)->create(['valid_from' => null, 'valid_until' => null]);

        expect($expired->fresh()->accreditation)->toBeNull()
            ->and($future->fresh()->accreditation)->toBeNull()
            ->and($open->fresh()->accreditation)->not->toBeNull();
    });

    it('menyembunyikan akreditasi kedaluwarsa dari halaman Akreditasi, beranda jurnal, dan sidebar', function () {
        $journal = Journal::factory()->create(['name' => 'Jurnal Kedaluwarsa']);
        JournalAccreditation::factory()->for($journal)->expired()->rank(2)->create(['sk_number' => 'SK-LAWAS-1']);

        $this->get(route('site.akreditasi'))->assertDontSee('Jurnal Kedaluwarsa');
        $this->get(route('journal.home', $journal))->assertDontSee('SINTA 2')->assertDontSee('SK-LAWAS-1');
    });

    it('menampilkan peringatan di Atur Jurnal bila akreditasi sudah atau segera berakhir', function () {
        $acc = JournalAccreditation::factory()->for($this->journal)->expired()->rank(4)->create();

        $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))
            ->assertSee('Akreditasi sudah berakhir')
            ->assertSee('tidak ditampilkan di situs publik');

        $acc->update(['valid_from' => today()->subYear(), 'valid_until' => today()->addDays(30)]);

        $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))
            ->assertSee('Akreditasi segera berakhir')
            ->assertSee('habis dalam 30 hari');
    });

    it('tidak memperingatkan akreditasi yang masih lama berlaku', function () {
        JournalAccreditation::factory()->for($this->journal)->create();

        $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))
            ->assertDontSee('Akreditasi segera berakhir')
            ->assertDontSee('Akreditasi sudah berakhir');
    });
});

describe('tampilan publik', function () {
    it('menampilkan peringkat, masa berlaku, SK, dan tautan verifikasi SINTA', function () {
        $journal = Journal::factory()->create(['name' => 'Jurnal Terverifikasi']);
        JournalAccreditation::factory()->for($journal)->rank(2)->create([
            'sk_number'   => 'SK-VERIF-9',
            'valid_until' => '2030-06-15',
            'sinta_url'   => 'https://sinta.kemdiktisaintek.go.id/journals/profile/777',
        ]);

        $this->get(route('site.akreditasi'))
            ->assertOk()
            ->assertSee('Jurnal Terverifikasi')
            ->assertSee('SINTA 2')
            ->assertSee('Berlaku s.d. 15 Juni 2030')
            ->assertSee('https://sinta.kemdiktisaintek.go.id/journals/profile/777', false);

        $this->get(route('journal.home', $journal))
            ->assertSee('SK-VERIF-9')
            ->assertSee('Verifikasi di SINTA');
    });

    it('menaruh peringkat terbaik lebih dulu lalu menurut nama', function () {
        Journal::factory()->accredited(3)->create(['name' => 'Aa Tiga']);
        Journal::factory()->accredited(1)->create(['name' => 'Zz Satu']);
        Journal::factory()->accredited(1)->create(['name' => 'Bb Satu']);

        $this->get(route('site.akreditasi'))->assertSeeInOrder(['Bb Satu', 'Zz Satu', 'Aa Tiga']);
    });
});

describe('Admin Sistem', function () {
    it('mengisi akreditasi dari form jurnal dan menyaring daftar menurut peringkat yang berlaku', function () {
        $sysadmin = userWithRole(RoleSlug::SystemAdmin);

        $this->actingAs($sysadmin)->put(route('admin.journals.update', $this->journal), accreditationPayload($this->journal, [
            'slug' => $this->journal->slug, 'status' => 'active',
        ]))->assertSessionHasNoErrors();

        expect($this->journal->accreditations()->sole()->rank)->toBe(2);

        $lain = Journal::factory()->create(['name' => 'Jurnal Peringkat Lima']);
        JournalAccreditation::factory()->for($lain)->rank(5)->create();
        $lawas = Journal::factory()->create(['name' => 'Jurnal Peringkat Dua Lawas']);
        JournalAccreditation::factory()->for($lawas)->expired()->rank(2)->create();

        $this->actingAs($sysadmin)->get(route('admin.journals.index', ['accreditation' => 2]))
            ->assertOk()
            ->assertSee('Jurnal Uji Akreditasi')
            ->assertDontSee('Jurnal Peringkat Lima')
            ->assertDontSee('Jurnal Peringkat Dua Lawas');
    });

    it('menyertakan akreditasi berlaku dalam ekspor CSV', function () {
        $sysadmin = userWithRole(RoleSlug::SystemAdmin);
        JournalAccreditation::factory()->for($this->journal)->rank(3)->create();

        $csv = $this->actingAs($sysadmin)->get(route('admin.journals.export'))->streamedContent();

        expect($csv)->toContain('SINTA 3');
    });
});
