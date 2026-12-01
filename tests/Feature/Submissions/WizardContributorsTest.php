<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\User;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
    $this->author->update(['name' => 'Budi Pengirim', 'affiliation' => 'Universitas A', 'country' => 'ID', 'orcid' => '0000-0001-2345-6789']);
    $this->draft = Submission::factory()->create([
        'journal_id'             => $this->journal->id,
        'author_id'              => $this->author->id,
        'requirements_agreed_at' => now(),
        'requirements_snapshot'  => [],
    ]);
    SubmissionFile::factory()->for($this->draft)->create(['uploaded_by' => $this->author->id]);
});

function coauthor(array $overrides = []): array
{
    return array_merge(['author_name' => 'Citra Dewi', 'email' => 'citra@example.test', 'affiliation' => 'Institut B', 'country' => 'MY', 'orcid' => ''], $overrides);
}

function addCoauthor(object $test, Submission $submission, array $data, $as = null)
{
    return $test->actingAs($as ?? $submission->author)->post(route('wizard.contributors.store', $submission), $data);
}

function openAuthors(object $test, Submission $submission): void
{
    $test->actingAs($submission->author)->get(route('wizard.metadata', $submission))->assertOk();
}

describe('penulis pertama', function () {
    it('menjadikan pengirim penulis pertama dari profilnya dan penulis korespondensi', function () {
        openAuthors($this, $this->draft);

        $first = SubmissionAuthor::sole();

        expect($first->user_id)->toBe($this->author->id)
            ->and($first->author_name)->toBe('Budi Pengirim')
            ->and($first->email)->toBe($this->author->email)
            ->and($first->affiliation)->toBe('Universitas A')
            ->and($first->country)->toBe('ID')
            ->and($first->orcid)->toBe('0000-0001-2345-6789')
            ->and($first->contributor_role)->toBe('author')
            ->and($first->author_order)->toBe(1)
            ->and($first->is_corresponding)->toBeTrue();
    });

    it('tidak menggandakan penulis pengirim saat halaman dibuka berulang', function () {
        openAuthors($this, $this->draft);
        openAuthors($this, $this->draft);

        expect(SubmissionAuthor::count())->toBe(1);
    });
});

describe('menambah co-author', function () {
    it('menambah di urutan berikutnya, bukan korespondensi, tanpa tautan akun bila email tak dikenal', function () {
        openAuthors($this, $this->draft);

        addCoauthor($this, $this->draft, coauthor())->assertRedirect()->assertSessionHasNoErrors();

        $second = SubmissionAuthor::where('email', 'citra@example.test')->sole();

        expect($second->author_order)->toBe(2)
            ->and($second->is_corresponding)->toBeFalse()
            ->and($second->user_id)->toBeNull()
            ->and($second->country)->toBe('MY')
            ->and($second->contributor_role)->toBe('author');
    });

    it('tidak menautkan co-author ke akun yang emailnya cocok, tetapi menandainya sebagai kemungkinan co-author (temuan audit F05)', function () {
        $account = User::factory()->create(['email' => 'dewi@example.test']);

        addCoauthor($this, $this->draft, coauthor(['email' => 'Dewi@Example.TEST']));

        expect(SubmissionAuthor::where('author_name', 'Citra Dewi')->sole()->user_id)->toBeNull()
            ->and($this->draft->fresh()->isWrittenBy($account))->toBeFalse()
            ->and($this->draft->fresh()->listsAsCoauthor($account))->toBeTrue();
    });

    it('menolak email ganda dalam satu naskah, termasuk email pengirim', function () {
        openAuthors($this, $this->draft);
        addCoauthor($this, $this->draft, coauthor());

        addCoauthor($this, $this->draft, coauthor(['author_name' => 'Lain']))->assertSessionHasErrors('email');
        addCoauthor($this, $this->draft, coauthor(['email' => $this->author->email]))->assertSessionHasErrors('email');

        expect(SubmissionAuthor::count())->toBe(2);
    });

    it('mengizinkan email yang sama di naskah lain', function () {
        $other = Submission::factory()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id, 'requirements_agreed_at' => now()]);
        SubmissionFile::factory()->for($other)->create(['uploaded_by' => $this->author->id]);

        addCoauthor($this, $this->draft, coauthor())->assertSessionHasNoErrors();
        addCoauthor($this, $other, coauthor())->assertSessionHasNoErrors();
    });

    it('memvalidasi isian', function (array $override, string $field) {
        addCoauthor($this, $this->draft, coauthor($override))->assertSessionHasErrors($field);

        expect(SubmissionAuthor::where('author_name', '!=', 'Budi Pengirim')->count())->toBe(0);
    })->with([
        'nama kosong'      => [['author_name' => ''], 'author_name'],
        'email kosong'     => [['email' => ''], 'email'],
        'email salah'      => [['email' => 'bukan-email'], 'email'],
        'orcid salah'      => [['orcid' => '12345'], 'orcid'],
        'negara salah'     => [['country' => 'ZZ'], 'country'],
        'nama kepanjangan' => [['author_name' => str_repeat('x', 151)], 'author_name'],
    ]);

    it('menerima ORCID berformat benar termasuk akhiran X', function () {
        addCoauthor($this, $this->draft, coauthor(['orcid' => '0000-0002-1825-009X']))->assertSessionHasNoErrors();
    });

    it('tidak memberi co-author akses ke naskah walau emailnya punya akun', function () {
        $account = User::factory()->create(['email' => 'dewi@example.test']);
        grantRole($account, RoleSlug::Author, $this->journal);

        addCoauthor($this, $this->draft, coauthor(['email' => 'dewi@example.test']));

        $this->actingAs($account)->get(route('wizard.metadata', $this->draft))->assertForbidden();
    });
});

describe('mengubah penulis', function () {
    it('mengubah data tanpa menautkan akun menurut email baru', function () {
        openAuthors($this, $this->draft);
        addCoauthor($this, $this->draft, coauthor());
        $contributor = SubmissionAuthor::where('email', 'citra@example.test')->sole();
        $account     = User::factory()->create(['email' => 'baru@example.test']);

        $this->actingAs($this->author)
            ->put(route('wizard.contributors.update', [$this->draft, $contributor]), coauthor(['author_name' => 'Citra Baru', 'email' => 'baru@example.test']))
            ->assertSessionHasNoErrors();

        expect($contributor->fresh()->author_name)->toBe('Citra Baru')
            ->and($contributor->fresh()->user_id)->toBeNull()
            ->and($this->draft->fresh()->listsAsCoauthor($account))->toBeTrue();
    });

    it('menjaga baris pengirim tetap tertaut ke akun pengirim walau emailnya diubah', function () {
        openAuthors($this, $this->draft);
        $submitter = SubmissionAuthor::sole();

        $this->actingAs($this->author)
            ->put(route('wizard.contributors.update', [$this->draft, $submitter]), coauthor(['author_name' => 'Budi Ubah', 'email' => 'kontak@example.test']))
            ->assertSessionHasNoErrors();

        expect($submitter->fresh()->user_id)->toBe($this->author->id)
            ->and($submitter->fresh()->email)->toBe('kontak@example.test');
    });

    it('membolehkan menyimpan tanpa mengubah email sendiri (unik mengabaikan baris ini)', function () {
        addCoauthor($this, $this->draft, coauthor());
        $contributor = SubmissionAuthor::where('email', 'citra@example.test')->sole();

        $this->actingAs($this->author)
            ->put(route('wizard.contributors.update', [$this->draft, $contributor]), coauthor(['affiliation' => 'Baru']))
            ->assertSessionHasNoErrors();
    });
});

describe('urutan', function () {
    beforeEach(function () {
        openAuthors($this, $this->draft);
        addCoauthor($this, $this->draft, coauthor(['author_name' => 'Kedua', 'email' => 'dua@example.test']));
        addCoauthor($this, $this->draft, coauthor(['author_name' => 'Ketiga', 'email' => 'tiga@example.test']));
    });

    it('menaikkan dan menurunkan dengan nomor 1..n tanpa kembar', function () {
        $third = SubmissionAuthor::where('author_name', 'Ketiga')->sole();

        $this->actingAs($this->author)->post(route('wizard.contributors.move', [$this->draft, $third]), ['direction' => 'up']);

        expect($this->draft->contributors()->pluck('author_name')->all())->toBe(['Budi Pengirim', 'Ketiga', 'Kedua'])
            ->and($this->draft->contributors()->pluck('author_order')->all())->toBe([1, 2, 3]);
    });

    it('tidak berbuat apa-apa bila sudah di ujung', function () {
        $first = $this->draft->contributors()->first();

        $this->actingAs($this->author)->post(route('wizard.contributors.move', [$this->draft, $first]), ['direction' => 'up'])->assertRedirect();

        expect($this->draft->contributors()->pluck('author_name')->first())->toBe('Budi Pengirim');
    });

    it('menolak arah yang tidak dikenal', function () {
        $first = $this->draft->contributors()->first();

        $this->actingAs($this->author)->post(route('wizard.contributors.move', [$this->draft, $first]), ['direction' => 'samping'])->assertSessionHasErrors('direction');
    });

    it('memindah penulis langsung ke posisi tujuan lewat daftar seret', function () {
        $first = $this->draft->contributors()->first();

        $this->actingAs($this->author)->postJson(route('wizard.contributors.move', [$this->draft, $first]), ['position' => 3])->assertNoContent();

        expect($this->draft->contributors()->pluck('author_name')->all())->toBe(['Kedua', 'Ketiga', 'Budi Pengirim'])
            ->and($this->draft->contributors()->pluck('author_order')->all())->toBe([1, 2, 3]);
    });
});

describe('penulis korespondensi', function () {
    beforeEach(function () {
        openAuthors($this, $this->draft);
        addCoauthor($this, $this->draft, coauthor());
        $this->second = SubmissionAuthor::where('email', 'citra@example.test')->sole();
    });

    it('memindahkan tanda sehingga tepat satu penulis korespondensi', function () {
        $this->actingAs($this->author)->post(route('wizard.contributors.corresponding', [$this->draft, $this->second]));

        expect($this->draft->contributors()->where('is_corresponding', true)->pluck('id')->all())->toBe([$this->second->id]);
    });

    it('menolak menghapus penulis korespondensi sebelum tandanya dipindahkan', function () {
        $this->actingAs($this->author)->post(route('wizard.contributors.corresponding', [$this->draft, $this->second]));

        $this->actingAs($this->author)
            ->delete(route('wizard.contributors.destroy', [$this->draft, $this->second]))
            ->assertSessionHasErrors('contributors');

        expect(SubmissionAuthor::count())->toBe(2);
    });
});

describe('menghapus', function () {
    it('menghapus co-author dan menyusun ulang nomor urut', function () {
        openAuthors($this, $this->draft);
        addCoauthor($this, $this->draft, coauthor(['author_name' => 'Kedua', 'email' => 'dua@example.test']));
        addCoauthor($this, $this->draft, coauthor(['author_name' => 'Ketiga', 'email' => 'tiga@example.test']));
        $second = SubmissionAuthor::where('author_name', 'Kedua')->sole();

        $this->actingAs($this->author)->delete(route('wizard.contributors.destroy', [$this->draft, $second]))->assertRedirect();

        expect($this->draft->contributors()->pluck('author_name')->all())->toBe(['Budi Pengirim', 'Ketiga'])
            ->and($this->draft->contributors()->pluck('author_order')->all())->toBe([1, 2]);
    });

    it('tidak pernah menghapus penulis pengirim', function () {
        openAuthors($this, $this->draft);
        $submitter = SubmissionAuthor::sole();

        $this->actingAs($this->author)
            ->delete(route('wizard.contributors.destroy', [$this->draft, $submitter]))
            ->assertSessionHasErrors('contributors');

        expect(SubmissionAuthor::count())->toBe(1);
    });
});

describe('isian metadata yang belum disimpan', function () {
    beforeEach(function () {
        $this->draft->update(['title' => 'Judul tersimpan', 'subtitle' => 'Subjudul tersimpan', 'abstract' => null, 'keywords' => ['lama']]);
        openAuthors($this, $this->draft);
        addCoauthor($this, $this->draft, coauthor());
        $this->second   = SubmissionAuthor::where('email', 'citra@example.test')->sole();
        $this->metadata = ['title' => 'Judul diketik', 'subtitle' => '', 'abstract' => 'Abstrak diketik', 'keywords' => ['riset', 'daerah']];
    });

    it('dikembalikan setelah daftar penulis diubah tanpa disimpan ke database', function (Closure $act) {
        $response   = $act->call($this);
        $isRejected = (bool) session('errors')?->has('email');

        $response->assertSessionHasInput('title', 'Judul diketik')
            ->assertSessionHasInput('abstract', 'Abstrak diketik')
            ->assertSessionHasInput('keywords', ['riset', 'daerah']);

        // Isian penulis hanya kembali bila form penulisnya yang ditolak validasi (perilaku bawaan Laravel)
        expect(array_key_exists('author_name', session()->getOldInput()))->toBe($isRejected)
            ->and($this->draft->fresh()->title)->toBe('Judul tersimpan')
            ->and($this->draft->fresh()->abstract)->toBeNull();
    })->with([
        'tambah'                 => [fn () => addCoauthor($this, $this->draft, coauthor(['email' => 'tiga@example.test']) + $this->metadata)->assertSessionHasNoErrors()],
        'ubah'                   => [fn () => $this->actingAs($this->author)->put(route('wizard.contributors.update', [$this->draft, $this->second]), coauthor() + $this->metadata)],
        'jadikan korespondensi'  => [fn () => $this->actingAs($this->author)->post(route('wizard.contributors.corresponding', [$this->draft, $this->second]), $this->metadata)],
        'hapus'                  => [fn () => $this->actingAs($this->author)->delete(route('wizard.contributors.destroy', [$this->draft, $this->second]), $this->metadata)],
        'hapus pengirim ditolak' => [fn () => $this->actingAs($this->author)->delete(route('wizard.contributors.destroy', [$this->draft, $this->draft->contributors()->first()]), $this->metadata)->assertSessionHasErrors('contributors')],
        'isian penulis ditolak'  => [fn () => addCoauthor($this, $this->draft, coauthor(['email' => 'bukan-email']) + $this->metadata)->assertSessionHasErrors('email')],
    ]);

    it('tampil lagi di formulir, termasuk kolom dan kata kunci yang dikosongkan', function () {
        addCoauthor($this, $this->draft, coauthor(['email' => 'tiga@example.test', 'title' => 'Judul diketik', 'subtitle' => '', 'abstract' => 'Abstrak diketik']));

        $this->get(route('wizard.metadata', $this->draft))
            ->assertSee('value="Judul diketik"', false)
            ->assertSee('Abstrak diketik')
            ->assertDontSee('value="Subjudul tersimpan"', false)
            ->assertViewHas('keywords', 'lama')
            ->assertSee('tags: [],', false);
    });

    it('menandai formulir metadata dan panel penulis untuk dibawa serta dibandingkan dengan nilai tersimpan', function () {
        $this->actingAs($this->author)->get(route('wizard.metadata', $this->draft))
            ->assertSee('data-carry-form="metadata-form"', false)
            ->assertSee('id="metadata-form"', false)
            ->assertSee('data-saved="'.e(json_encode(['prefix' => $this->draft->prefix, 'title' => 'Judul tersimpan', 'subtitle' => 'Subjudul tersimpan', 'abstract' => null, 'keywords' => ['lama'], 'comments_for_editor' => $this->draft->comments_for_editor])).'"', false);
    });
});

describe('isolasi dan otorisasi', function () {
    it('menjawab 404 untuk penulis milik naskah lain, walau naskah itu juga milik pengguna ini', function () {
        $other   = Submission::factory()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);
        $foreign = SubmissionAuthor::factory()->for($other)->create();

        $this->actingAs($this->author)->put(route('wizard.contributors.update', [$this->draft, $foreign]), coauthor())->assertNotFound();
        $this->actingAs($this->author)->delete(route('wizard.contributors.destroy', [$this->draft, $foreign]))->assertNotFound();
        $this->actingAs($this->author)->post(route('wizard.contributors.move', [$this->draft, $foreign]), ['direction' => 'up'])->assertNotFound();
        $this->actingAs($this->author)->post(route('wizard.contributors.corresponding', [$this->draft, $foreign]))->assertNotFound();

        expect($foreign->fresh()->author_name)->toBe($foreign->author_name);
    });

    it('menjawab 403 untuk pengguna lain walau datanya kosong', function () {
        openAuthors($this, $this->draft);
        $submitter = SubmissionAuthor::sole();
        $stranger  = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($stranger)->post(route('wizard.contributors.store', $this->draft), [])->assertForbidden();
        $this->actingAs($stranger)->put(route('wizard.contributors.update', [$this->draft, $submitter]), [])->assertForbidden();
        $this->actingAs($stranger)->delete(route('wizard.contributors.destroy', [$this->draft, $submitter]))->assertForbidden();
        $this->actingAs($stranger)->post(route('wizard.contributors.move', [$this->draft, $submitter]), ['direction' => 'up'])->assertForbidden();
        $this->actingAs($stranger)->post(route('wizard.contributors.corresponding', [$this->draft, $submitter]))->assertForbidden();
    });

    it('mengunci daftar penulis setelah naskah dikirim', function () {
        $submitted = Submission::factory()->submitted()->create(['author_id' => $this->author->id]);
        SubmissionFile::factory()->for($submitted)->create(['uploaded_by' => $this->author->id]);
        $contributor = SubmissionAuthor::factory()->for($submitted)->create();

        addCoauthor($this, $submitted, coauthor())->assertForbidden();
        $this->actingAs($this->author)->delete(route('wizard.contributors.destroy', [$submitted, $contributor]))->assertForbidden();

        expect($submitted->contributors()->count())->toBe(1);
    });

    it('menolak penambahan sebelum persyaratan disetujui atau naskah utama diunggah', function () {
        $noManuscript = Submission::factory()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id, 'requirements_agreed_at' => now()]);

        addCoauthor($this, $noManuscript, coauthor())->assertForbidden();
        expect(SubmissionAuthor::count())->toBe(0);
    });
});
