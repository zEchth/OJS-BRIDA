<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
    $this->draft   = Submission::factory()->untitled()->create([
        'journal_id'             => $this->journal->id,
        'author_id'              => $this->author->id,
        'requirements_agreed_at' => now(),
        'requirements_snapshot'  => [],
    ]);
    SubmissionFile::factory()->for($this->draft)->create(['uploaded_by' => $this->author->id]);
});

function saveMetadata(object $test, Submission $submission, array $data, $as = null)
{
    return $test->actingAs($as ?? $submission->author)->put(route('wizard.metadata.update', $submission), $data);
}

describe('menyimpan', function () {
    it('menyimpan semua kolom dan lanjut ke Konfirmasi', function () {
        saveMetadata($this, $this->draft, [
            'prefix'              => 'The',
            'title'               => 'Pembangkit Listrik Mikrohidro',
            'subtitle'            => 'Studi Kasus Desa',
            'abstract'            => 'Abstrak naskah.',
            'comments_for_editor' => 'Mohon perhatian khusus.',
            'keywords'            => 'energi, mikrohidro, desa',
        ])->assertRedirect(route('wizard.confirm', $this->draft))->assertSessionHasNoErrors();

        $draft = $this->draft->fresh();

        expect($draft->prefix)->toBe('The')
            ->and($draft->title)->toBe('Pembangkit Listrik Mikrohidro')
            ->and($draft->subtitle)->toBe('Studi Kasus Desa')
            ->and($draft->abstract)->toBe('Abstrak naskah.')
            ->and($draft->comments_for_editor)->toBe('Mohon perhatian khusus.')
            ->and($draft->keywords)->toBe(['energi', 'mikrohidro', 'desa'])
            ->and($draft->isDraft())->toBeTrue();
    });

    it('menyimpan draft tidak lengkap: cukup judul', function () {
        saveMetadata($this, $this->draft, ['title' => 'Hanya Judul'])->assertSessionHasNoErrors();

        $draft = $this->draft->fresh();

        expect($draft->title)->toBe('Hanya Judul')
            ->and($draft->abstract)->toBeNull()
            ->and($draft->keywords)->toBeNull();
    });

    it('mewajibkan judul dan tidak mengubah apa pun bila kosong', function () {
        saveMetadata($this, $this->draft, ['title' => '', 'abstract' => 'Tidak boleh tersimpan'])->assertSessionHasErrors('title');

        expect($this->draft->fresh()->title)->toBe('')->and($this->draft->fresh()->abstract)->toBeNull();
    });

    it('mengosongkan kolom opsional yang dihapus', function () {
        saveMetadata($this, $this->draft, ['title' => 'Judul', 'subtitle' => 'Sub', 'abstract' => 'Isi', 'keywords' => 'a, b, c']);
        saveMetadata($this, $this->draft, ['title' => 'Judul']);

        $draft = $this->draft->fresh();
        expect($draft->subtitle)->toBeNull()->and($draft->abstract)->toBeNull()->and($draft->keywords)->toBeNull();
    });
});

describe('kata kunci', function () {
    it('memisah dengan koma, titik koma, atau baris baru dan membersihkan spasi', function () {
        saveMetadata($this, $this->draft, ['title' => 'J', 'keywords' => "  energi ;desa,\nmikro   hidro ,, "]);

        expect($this->draft->fresh()->keywords)->toBe(['energi', 'desa', 'mikro hidro']);
    });

    it('membuang duplikat tanpa membedakan huruf besar kecil', function () {
        saveMetadata($this, $this->draft, ['title' => 'J', 'keywords' => 'Energi, energi, ENERGI, desa']);

        expect($this->draft->fresh()->keywords)->toBe(['Energi', 'desa']);
    });

    it('menolak lebih dari 8 butir', function () {
        saveMetadata($this, $this->draft, ['title' => 'J', 'keywords' => 'a,b,c,d,e,f,g,h,i'])->assertSessionHasErrors('keywords');
    });

    it('menerima tepat 8 butir dan draft dengan kurang dari 3 butir', function () {
        saveMetadata($this, $this->draft, ['title' => 'J', 'keywords' => 'a,b,c,d,e,f,g,h'])->assertSessionHasNoErrors();
        saveMetadata($this, $this->draft, ['title' => 'J', 'keywords' => 'a'])->assertSessionHasNoErrors();

        expect($this->draft->fresh()->keywords)->toBe(['a']);
    });

    it('menolak satu butir lebih dari 60 karakter', function () {
        saveMetadata($this, $this->draft, ['title' => 'J', 'keywords' => str_repeat('x', 61)])->assertSessionHasErrors('keywords.0');
    });
});

describe('batas panjang', function () {
    it('menolak kolom yang melebihi batas', function (string $field, int $length) {
        saveMetadata($this, $this->draft, ['title' => 'J', $field => str_repeat('x', $length)])->assertSessionHasErrors($field);
    })->with([
        'judul'    => ['title', 256],
        'subjudul' => ['subtitle', 256],
        'prefix'   => ['prefix', 51],
        'abstrak'  => ['abstract', 3001],
        'komentar' => ['comments_for_editor', 5001],
    ]);

    it('menerima abstrak tepat 3000 karakter', function () {
        saveMetadata($this, $this->draft, ['title' => 'J', 'abstract' => str_repeat('x', 3000)])->assertSessionHasNoErrors();
    });
});

describe('tampilan', function () {
    it('mengisi ulang data yang sudah tersimpan, kata kunci sebagai tag', function () {
        saveMetadata($this, $this->draft, ['title' => 'Judul Tersimpan', 'abstract' => 'Abstrak tersimpan', 'keywords' => 'energi, desa']);

        $this->actingAs($this->author)
            ->get(route('wizard.metadata', $this->draft))
            ->assertOk()
            ->assertSee('value="Judul Tersimpan"', false)
            ->assertSee('Abstrak tersimpan')
            ->assertSee('energi', false)->assertSee('desa', false)->assertSee('tags: JSON.parse', false)
            ->assertSee('Ketik satu kata kunci lalu tekan Enter');
    });

    it('menerima kata kunci sebagai array tag dan membersihkan duplikatnya', function () {
        saveMetadata($this, $this->draft, ['title' => 'J', 'keywords' => ['energi', ' Desa ', 'ENERGI']])->assertSessionHasNoErrors();

        expect($this->draft->fresh()->keywords)->toBe(['energi', 'Desa']);
    });

    it('menyediakan tombol Tambah contributor yang membuka modal', function () {
        $this->actingAs($this->author)
            ->get(route('wizard.metadata', $this->draft))
            ->assertSee('Tambah contributor')
            ->assertSee('add-contributor-title', false)
            ->assertSee('addOpen', false);
    });

    it('menampilkan di Konfirmasi bahwa judul belum diisi sampai metadata disimpan', function () {
        $this->actingAs($this->author)->get(route('wizard.confirm', $this->draft))
            ->assertOk()
            ->assertSee('Judul naskah belum diisi.');

        saveMetadata($this, $this->draft, ['title' => 'Judul']);

        $this->actingAs($this->author)->get(route('wizard.confirm', $this->draft))
            ->assertOk()
            ->assertDontSee('Judul naskah belum diisi.');
    });
});

describe('urutan langkah dan otorisasi', function () {
    it('menolak simpan sebelum persyaratan disetujui atau naskah utama diunggah', function () {
        $noRequirements = Submission::factory()->untitled()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);
        $noManuscript   = Submission::factory()->untitled()->create([
            'journal_id' => $this->journal->id, 'author_id' => $this->author->id, 'requirements_agreed_at' => now(),
        ]);

        saveMetadata($this, $noRequirements, ['title' => 'J'])->assertForbidden();
        saveMetadata($this, $noManuscript, ['title' => 'J'])->assertForbidden();

        expect($noRequirements->fresh()->title)->toBe('')->and($noManuscript->fresh()->title)->toBe('');
    });

    it('menjawab 403 untuk pengguna lain walau datanya kosong', function () {
        saveMetadata($this, $this->draft, [], userWithRole(RoleSlug::Author, $this->journal))->assertForbidden();
    });

    it('mengunci naskah yang sudah dikirim', function () {
        $submitted = Submission::factory()->submitted()->create(['author_id' => $this->author->id, 'title' => 'Asli']);
        SubmissionFile::factory()->for($submitted)->create(['uploaded_by' => $this->author->id]);

        saveMetadata($this, $submitted, ['title' => 'Diubah'])->assertForbidden();
        $this->actingAs($this->author)->get(route('wizard.metadata', $submitted))->assertForbidden();

        expect($submitted->fresh()->title)->toBe('Asli');
    });
});
