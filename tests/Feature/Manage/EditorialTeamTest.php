<?php

use App\Enums\RoleSlug;
use App\Models\EditorialMember;
use App\Models\EditorialRole;
use App\Models\Journal;
use App\Models\JournalPage;
use App\Services\JournalProvisioner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->role    = EditorialRole::factory()->create(['journal_id' => $this->journal->id, 'name' => 'Editor in Chief', 'sort_order' => 1]);
});

describe('kelola', function () {
    it('membuka halaman kelola dan mengisi peran bawaan tanpa membuat halaman apa pun', function () {
        $other = Journal::factory()->create();

        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $other))
            ->get(route('journal.manage.team.index', $other))
            ->assertOk()
            ->assertSee('Editor in Chief')
            ->assertSee('Copy Editor');

        expect(JournalPage::where('journal_id', $other->id)->count())->toBe(0);
    });

    it('menyimpan pengantar di jurnal, dibersihkan, tanpa membuat halaman Quick Menu', function () {
        $this->actingAs($this->admin)
            ->put(route('journal.manage.team.intro.update', $this->journal), ['editorial_intro' => '<p>Selamat <strong>datang</strong></p><script>alert(1)</script>'])
            ->assertSessionHasNoErrors();

        $intro = $this->journal->fresh()->editorial_intro;

        expect($intro)->toContain('<strong>datang</strong>')->not->toContain('<script')
            ->and(JournalPage::where('journal_id', $this->journal->id)->count())->toBe(0);

        $this->actingAs($this->admin)->put(route('journal.manage.team.intro.update', $this->journal), ['editorial_intro' => '<p></p>']);

        expect($this->journal->fresh()->editorial_intro)->toBeNull();
    });

    it('tidak membuat halaman editorial-board pada provisioning jurnal baru', function () {
        $fresh = Journal::factory()->create();
        app(JournalProvisioner::class)->provision($fresh);

        expect(JournalPage::where('journal_id', $fresh->id)->where('slug', 'editorial-board')->exists())->toBeFalse();
    });

    it('menambah peran dan menolak nama kembar', function () {
        $this->actingAs($this->admin)->post(route('journal.manage.team.roles.store', $this->journal), ['name' => 'Dewan Penasihat'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('journal.manage.team.roles.store', $this->journal), ['name' => 'Dewan Penasihat'])->assertSessionHasErrors('name');

        expect(EditorialRole::where('journal_id', $this->journal->id)->where('name', 'Dewan Penasihat')->count())->toBe(1);
    });

    it('menambah anggota dengan foto dan menyimpannya di folder jurnal', function () {
        $this->actingAs($this->admin)->post(route('journal.manage.team.members.store', $this->journal), [
            'editorial_role_id' => $this->role->id,
            'name'              => 'Dr. Ani Lestari',
            'affiliation'       => 'Universitas X',
            'orcid'             => '0000-0002-1825-0097',
            'email'             => 'ani@contoh.id',
            'photo'             => UploadedFile::fake()->image('ani.jpg', 400, 400),
        ])->assertSessionHasNoErrors();

        $member = EditorialMember::firstWhere('name', 'Dr. Ani Lestari');

        expect($member->show_email)->toBeFalse()
            ->and($member->photo_path)->toStartWith("journals/{$this->journal->id}/team/");
        Storage::disk('s3')->assertExists($member->photo_path);
    });

    it('menolak ORCID salah, peran jurnal lain, dan foto bukan gambar atau di atas 5 MB', function () {
        $foreign = EditorialRole::factory()->create();
        $base    = ['editorial_role_id' => $this->role->id, 'name' => 'Budi'];

        foreach ([
            ['orcid' => '123'],
            ['editorial_role_id' => $foreign->id],
            ['photo' => UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml')],
            ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)->size(5121)],
        ] as $bad) {
            $this->actingAs($this->admin)
                ->post(route('journal.manage.team.members.store', $this->journal), array_merge($base, $bad))
                ->assertSessionHasErrors();
        }

        expect(EditorialMember::count())->toBe(0);
    });

    it('mengubah anggota, mengganti dan menghapus foto lama', function () {
        $member = EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $this->role->id]);

        $this->actingAs($this->admin)->put(route('journal.manage.team.members.update', [$this->journal, $member]), [
            'editorial_role_id' => $this->role->id, 'name' => 'Nama Baru', 'photo' => UploadedFile::fake()->image('a.jpg', 300, 300),
        ])->assertSessionHasNoErrors();

        $first = $member->fresh()->photo_path;
        Storage::disk('s3')->assertExists($first);

        $this->actingAs($this->admin)->put(route('journal.manage.team.members.update', [$this->journal, $member]), [
            'editorial_role_id' => $this->role->id, 'name' => 'Nama Baru', 'remove_photo' => 1,
        ]);

        expect($member->fresh()->photo_path)->toBeNull();
        Storage::disk('s3')->assertMissing($first);
    });

    it('menukar urutan anggota dan peran', function () {
        $a = EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $this->role->id, 'sort_order' => 1]);
        $b = EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $this->role->id, 'sort_order' => 1]);

        $this->actingAs($this->admin)->post(route('journal.manage.team.members.move', [$this->journal, $b]), ['direction' => 'up']);

        expect($this->role->members()->pluck('id')->all())->toBe([$b->id, $a->id]);

        $second = EditorialRole::factory()->create(['journal_id' => $this->journal->id, 'sort_order' => 2]);
        $this->actingAs($this->admin)->post(route('journal.manage.team.roles.move', [$this->journal, $second]), ['direction' => 'up']);

        expect($this->journal->editorialRoles()->pluck('id')->all())->toBe([$second->id, $this->role->id]);
    });

    it('memindah anggota dan peran ke posisi tujuan lewat daftar seret', function () {
        $members = collect(range(1, 3))->map(fn ($i) => EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $this->role->id, 'sort_order' => $i]));

        $this->actingAs($this->admin)->postJson(route('journal.manage.team.members.move', [$this->journal, $members[2]]), ['position' => 1])->assertNoContent();
        expect($this->role->members()->pluck('id')->all())->toBe([$members[2]->id, $members[0]->id, $members[1]->id]);

        $second = EditorialRole::factory()->create(['journal_id' => $this->journal->id, 'sort_order' => 2]);
        $this->actingAs($this->admin)->postJson(route('journal.manage.team.roles.move', [$this->journal, $this->role]), ['position' => 2])->assertNoContent();
        expect($this->journal->editorialRoles()->pluck('id')->all())->toBe([$second->id, $this->role->id]);
    });

    it('menghapus peran beserta anggotanya dan fotonya', function () {
        $member = EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $this->role->id, 'photo_path' => 'journals/1/team/x.jpg']);
        Storage::disk('s3')->put('journals/1/team/x.jpg', 'x');

        $this->actingAs($this->admin)->delete(route('journal.manage.team.roles.destroy', [$this->journal, $this->role]))->assertRedirect();

        expect(EditorialMember::find($member->id))->toBeNull();
        Storage::disk('s3')->assertMissing('journals/1/team/x.jpg');
    });
});

describe('otorisasi dan isolasi', function () {
    it('menolak peran lain, tamu, dan Admin Jurnal jurnal lain', function () {
        $member = EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $this->role->id]);
        $other  = Journal::factory()->create();

        $this->get(route('journal.manage.team.index', $this->journal))->assertRedirect();
        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))->get(route('journal.manage.team.index', $this->journal))->assertForbidden();
        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $other))->get(route('journal.manage.team.index', $this->journal))->assertForbidden();

        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $other))
            ->put(route('journal.manage.team.members.update', [$other, $member]), ['editorial_role_id' => $this->role->id, 'name' => 'X'])
            ->assertNotFound();
    });
});

describe('halaman publik', function () {
    it('mengelompokkan anggota per peran sesuai urutan, menyembunyikan email, dan menaut ORCID', function () {
        $second = EditorialRole::factory()->create(['journal_id' => $this->journal->id, 'name' => 'Reviewer', 'sort_order' => 2]);
        EditorialRole::factory()->create(['journal_id' => $this->journal->id, 'name' => 'Peran Kosong', 'sort_order' => 3]);
        EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $second->id, 'name' => 'Rina Reviewer', 'email' => 'rina@rahasia.id']);
        EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $this->role->id, 'name' => 'Eka Editor', 'orcid' => '0000-0002-1825-0097', 'email' => 'eka@terbuka.id', 'show_email' => true]);

        $this->get(route('journal.team', $this->journal))
            ->assertOk()
            ->assertSeeInOrder(['Editor in Chief', 'Eka Editor', 'Reviewer', 'Rina Reviewer'])
            ->assertDontSee('Peran Kosong')
            ->assertSee('https://orcid.org/0000-0002-1825-0097', false)
            ->assertSee('eka@terbuka.id')
            ->assertDontSee('rina@rahasia.id');
    });

    it('menampilkan pengantar jurnal yang sudah dibersihkan, tanpa bergantung pada halaman Quick Menu', function () {
        $this->journal->update(['editorial_intro' => '<p>Selamat datang</p><script>alert(1)</script>']);

        $this->get(route('journal.team', $this->journal))->assertSee('Selamat datang')->assertDontSee('<script>alert(1)', false);

        $this->journal->update(['editorial_intro' => null]);

        $this->get(route('journal.team', $this->journal))->assertDontSee('Selamat datang');
    });

    it('menampilkan pesan ramah saat tim kosong dan menyajikan foto anggota', function () {
        $this->get(route('journal.team', $this->journal))->assertOk()->assertSee('Tim editorial belum diisi.');

        $member = EditorialMember::factory()->create(['journal_id' => $this->journal->id, 'editorial_role_id' => $this->role->id, 'photo_path' => 'journals/1/team/p.jpg']);
        Storage::disk('s3')->put('journals/1/team/p.jpg', 'x');

        $this->get(route('journal.team.photo', [$this->journal, $member]))->assertOk();
        $this->get(route('journal.team', $this->journal))->assertSee(route('journal.team.photo', [$this->journal, $member]), false);
    });

    it('menandai menu Editorial Team aktif', function () {
        $this->get(route('journal.team', $this->journal))->assertSee('aria-current="page"', false);
    });
});

it('mengisi peran bawaan hanya sekali saat provisioning', function () {
    $fresh = Journal::factory()->create();

    app(JournalProvisioner::class)->provision($fresh);
    app(JournalProvisioner::class)->provision($fresh);

    expect(EditorialRole::where('journal_id', $fresh->id)->count())->toBe(6);
});
