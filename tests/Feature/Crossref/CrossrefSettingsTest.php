<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Support\Navigation;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['abbreviation' => 'JTI']);
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

function crossrefPayload(array $overrides = []): array
{
    return $overrides + [
        'doi_prefix'        => '10.12345',
        'crossref_username' => 'depositor-jti',
        'crossref_password' => 'rahasia-crossref-123',
        'crossref_mode'     => 'test',
    ];
}

function crossrefUrl(object $test, string $name = 'edit'): string
{
    return route("journal.manage.crossref.{$name}", $test->journal);
}

it('membuka halaman pengaturan untuk Admin Jurnal dan Admin Sistem', function () {
    foreach ([$this->admin, userWithRole(RoleSlug::SystemAdmin)] as $user) {
        $this->actingAs($user)->get(crossrefUrl($this))->assertOk()->assertSee('Pendaftaran DOI ke Crossref');
    }
});

it('menolak peran lain dan pengguna jurnal lain, termasuk EIC', function (string $actor) {
    $user = match ($actor) {
        'eic'                 => $this->eic,
        'section-editor'      => userWithRole(RoleSlug::SectionEditor, $this->journal),
        'copy-editor'         => userWithRole(RoleSlug::CopyEditor, $this->journal),
        'reviewer'            => userWithRole(RoleSlug::Reviewer, $this->journal),
        'author'              => userWithRole(RoleSlug::Author, $this->journal),
        'admin-other-journal' => userWithRole(RoleSlug::JournalAdmin, Journal::factory()->create()),
        'eic-other-journal'   => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    $this->actingAs($user)->get(crossrefUrl($this))->assertForbidden();
    $this->actingAs($user)->put(crossrefUrl($this, 'update'), crossrefPayload())->assertForbidden();

    expect($this->journal->fresh()->crossref_username)->toBeNull();
})->with(['eic', 'section-editor', 'copy-editor', 'reviewer', 'author', 'admin-other-journal', 'eic-other-journal']);

it('menyimpan pengaturan dengan kata sandi terenkripsi', function () {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload(['crossref_mode' => 'production']))
        ->assertRedirect(crossrefUrl($this))->assertSessionHasNoErrors();

    $journal = $this->journal->fresh();
    $raw     = DB::table('journals')->where('id', $journal->id)->value('crossref_password');

    expect($journal->doi_prefix)->toBe('10.12345')
        ->and($journal->crossref_username)->toBe('depositor-jti')
        ->and($journal->crossref_mode)->toBe('production')
        ->and($journal->crossref_password)->toBe('rahasia-crossref-123')
        ->and($raw)->not->toContain('rahasia')->not->toBe('rahasia-crossref-123');
});

it('tidak pernah menampilkan kata sandi di halaman', function () {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload());

    $page = $this->actingAs($this->admin)->get(crossrefUrl($this))->assertOk();

    $page->assertDontSee('rahasia-crossref-123')
        ->assertSee('Kredensial lengkap')
        ->assertSee('Hapus kata sandi tersimpan')
        ->assertSee('depositor-jti');
    expect($page->getContent())->not->toContain(DB::table('journals')->where('id', $this->journal->id)->value('crossref_password'));
});

it('mempertahankan kata sandi bila dikosongkan dan menggantinya bila diisi', function () {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload());
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload(['crossref_password' => '', 'crossref_username' => 'depositor-baru']));

    expect($this->journal->fresh()->crossref_password)->toBe('rahasia-crossref-123')->and($this->journal->fresh()->crossref_username)->toBe('depositor-baru');

    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload(['crossref_password' => 'sandi-baru-456']));
    expect($this->journal->fresh()->crossref_password)->toBe('sandi-baru-456');
});

it('menghapus kata sandi tersimpan bila diminta', function () {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload());
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload(['crossref_password' => '', 'clear_password' => '1']))->assertSessionHasNoErrors();

    expect($this->journal->fresh()->crossref_password)->toBeNull();
    $this->actingAs($this->admin)->get(crossrefUrl($this))->assertSee('Belum lengkap');
});

it('memvalidasi prefix dan mode', function (array $payload, string $field) {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), $payload + crossrefPayload())->assertSessionHasErrors($field);

    expect($this->journal->fresh()->crossref_username)->toBeNull();
})->with([
    'prefix salah'     => [['doi_prefix' => '12345'], 'doi_prefix'],
    'mode salah'       => [['crossref_mode' => 'live'], 'crossref_mode'],
    'mode kosong'      => [['crossref_mode' => ''], 'crossref_mode'],
    'username panjang' => [['crossref_username' => str_repeat('a', 101)], 'crossref_username'],
]);

it('mewajibkan kredensial lengkap untuk mode produksi', function (array $override) {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), $override + crossrefPayload(['crossref_mode' => 'production']))
        ->assertSessionHasErrors('crossref_mode');

    expect($this->journal->fresh()->crossref_mode)->toBe('test');
})->with([
    'tanpa prefix'     => [['doi_prefix' => '']],
    'tanpa username'   => [['crossref_username' => '']],
    'tanpa kata sandi' => [['crossref_password' => '']],
]);

it('mengizinkan mode produksi memakai kata sandi yang sudah tersimpan, tetapi tidak bila dihapus', function () {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload());

    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload(['crossref_password' => '', 'crossref_mode' => 'production']))->assertSessionHasNoErrors();
    expect($this->journal->fresh()->crossref_mode)->toBe('production');

    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload(['crossref_password' => '', 'clear_password' => '1', 'crossref_mode' => 'production']))
        ->assertSessionHasErrors('crossref_mode');
});

it('tidak menyimpan kata sandi di sesi saat validasi gagal', function () {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload(['doi_prefix' => 'salah']))->assertSessionHasErrors('doi_prefix');

    expect(session()->getOldInput())->not->toHaveKey('crossref_password');
});

it('mengabaikan kolom lain yang dikirim bersama form', function () {
    $this->actingAs($this->admin)->put(crossrefUrl($this, 'update'), crossrefPayload([
        'status' => 'archived', 'slug' => 'diubah', 'doi_sequence' => 999, 'name' => 'Nama Diubah',
    ]));

    $journal = $this->journal->fresh();
    expect($journal->status)->toBe(Journal::STATUS_ACTIVE)->and($journal->slug)->not->toBe('diubah')
        ->and($journal->doi_sequence)->toBe(0)->and($journal->name)->not->toBe('Nama Diubah');
});

it('mengizinkan pengaturan untuk jurnal yang belum aktif', function () {
    $pending = Journal::factory()->pending()->create();
    $admin   = userWithRole(RoleSlug::JournalAdmin, $pending);

    $this->actingAs($admin)->put(route('journal.manage.crossref.update', $pending), crossrefPayload())->assertSessionHasNoErrors();

    expect($pending->fresh()->doi_prefix)->toBe('10.12345');
});

it('menampilkan Crossref & DOI sebagai tab Atur Jurnal, bukan menu sidebar, dan tidak lagi untuk EIC', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))
        ->assertOk()
        ->assertSee(crossrefUrl($this), false)
        ->assertSee('Crossref &amp; DOI', false);

    $assignment = $this->admin->journalRoles()->with(['role', 'journal'])->first();
    expect(collect(Navigation::for($assignment))->pluck('label')->all())->not->toContain('Crossref & DOI');

    $this->actingAs($this->eic)->get(route('journal.editorial.screening', $this->journal))->assertOk()->assertDontSee(crossrefUrl($this), false);
    $this->actingAs(userWithRole(RoleSlug::SectionEditor, $this->journal))->get(route('journal.editorial.assigned.index', $this->journal))->assertOk()->assertDontSee(crossrefUrl($this), false);
});

it('tidak lagi mengubah prefix DOI lewat tab Umum Atur Jurnal', function () {
    $this->journal->update(['doi_prefix' => '10.99999']);

    $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))->assertOk()->assertDontSee('name="doi_prefix"', false);

    $this->actingAs($this->admin)->put(route('journal.manage.settings.update', $this->journal), [
        'name' => $this->journal->name, 'contact_email' => 'a@b.id', 'doi_prefix' => '10.11111',
    ]);

    expect($this->journal->fresh()->doi_prefix)->toBe('10.99999');
});
