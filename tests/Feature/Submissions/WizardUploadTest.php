<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
    $this->draft   = Submission::factory()->create([
        'journal_id'             => $this->journal->id,
        'author_id'              => $this->author->id,
        'requirements_agreed_at' => now(),
        'requirements_snapshot'  => [],
    ]);
});

function uploadManuscript(object $test, Submission $submission, UploadedFile $file, $as = null)
{
    return $test->actingAs($as ?? $submission->author)
        ->post(route('wizard.files.manuscript', $submission), ['file' => $file]);
}

function uploadSupplementary(object $test, Submission $submission, UploadedFile $file)
{
    return $test->actingAs($submission->author)
        ->post(route('wizard.files.supplementary', $submission), ['file' => $file]);
}

/** Berkas siap pakai: baris + objek di disk palsu. */
function storedFile(Submission $submission, string $type = SubmissionFile::TYPE_MANUSCRIPT): SubmissionFile
{
    $path = "journals/{$submission->journal_id}/submissions/{$submission->id}/".fake()->uuid().'.pdf';
    Storage::disk('s3')->put($path, 'isi');

    return SubmissionFile::factory()->for($submission)->create([
        'uploaded_by'  => $submission->author_id,
        'file_type'    => $type,
        'storage_path' => $path,
        'file_name'    => $type === SubmissionFile::TYPE_MANUSCRIPT ? 'naskah-asli.pdf' : 'lampiran.pdf',
    ]);
}

describe('naskah utama', function () {
    it('menyimpan berkas ke S3 dengan nama UUID dan terlihat oleh reviewer', function () {
        uploadManuscript($this, $this->draft, UploadedFile::fake()->create('Naskah Saya.docx', 300))
            ->assertRedirect(route('wizard.upload', $this->draft))
            ->assertSessionHasNoErrors();

        $file = SubmissionFile::sole();

        expect($file->submission_id)->toBe($this->draft->id)
            ->and($file->uploaded_by)->toBe($this->author->id)
            ->and($file->file_stage)->toBe('submission')
            ->and($file->file_type)->toBe('manuscript')
            ->and($file->visible_to_reviewer)->toBeTrue()
            ->and($file->file_name)->toBe('Naskah Saya.docx')
            ->and($file->storage_path)->toStartWith("journals/{$this->journal->id}/submissions/{$this->draft->id}/")
            ->and($file->storage_path)->not->toContain('Naskah Saya');

        Storage::disk('s3')->assertExists($file->storage_path);
    });

    it('mengganti berkas lama: satu baris tetap, objek lama dihapus', function () {
        uploadManuscript($this, $this->draft, UploadedFile::fake()->create('lama.pdf', 100));
        $old = SubmissionFile::sole()->storage_path;

        uploadManuscript($this, $this->draft, UploadedFile::fake()->create('baru.docx', 100));

        $file = SubmissionFile::sole();
        expect($file->file_name)->toBe('baru.docx')->and($file->storage_path)->not->toBe($old);
        Storage::disk('s3')->assertMissing($old);
        Storage::disk('s3')->assertExists($file->storage_path);
    });

    it('menolak format di luar DOCX, DOC, ODT, RTF, dan PDF', function (string $name) {
        uploadManuscript($this, $this->draft, UploadedFile::fake()->create($name, 10))
            ->assertSessionHasErrors('file');

        expect(SubmissionFile::count())->toBe(0);
    })->with(['skrip.php', 'program.exe', 'gambar.png', 'arsip.zip', 'tabel.xlsx']);

    it('menolak berkas lebih dari 20 MB dan permintaan tanpa berkas', function () {
        uploadManuscript($this, $this->draft, UploadedFile::fake()->create('besar.pdf', 20481))->assertSessionHasErrors('file');

        $this->actingAs($this->author)->post(route('wizard.files.manuscript', $this->draft), [])->assertSessionHasErrors('file');
        expect(SubmissionFile::count())->toBe(0);
    });
});

describe('berkas pendukung', function () {
    it('menerima tiap kelompok format dan tidak menampilkannya ke reviewer', function (string $name) {
        uploadSupplementary($this, $this->draft, UploadedFile::fake()->create($name, 50))->assertSessionHasNoErrors();

        $file = SubmissionFile::sole();
        expect($file->file_type)->toBe('supplementary')->and($file->visible_to_reviewer)->toBeFalse();
    })->with(['data.xlsx', 'tabel.csv', 'catatan.txt', 'slide.pptx', 'foto.png', 'arsip.zip', 'lampiran.pdf']);

    it('menolak SVG, HTML, dan berkas yang dapat dieksekusi', function (string $name) {
        uploadSupplementary($this, $this->draft, UploadedFile::fake()->create($name, 10))->assertSessionHasErrors('file');

        expect(SubmissionFile::count())->toBe(0);
    })->with(['gambar.svg', 'halaman.html', 'program.exe', 'skrip.php', 'skrip.sh']);

    it('menolak berkas lebih dari 50 MB', function () {
        uploadSupplementary($this, $this->draft, UploadedFile::fake()->create('besar.zip', 51201))->assertSessionHasErrors('file');
    });

    it('membatasi sampai 10 berkas pendukung', function () {
        for ($i = 0; $i < 10; $i++) {
            storedFile($this->draft, SubmissionFile::TYPE_SUPPLEMENTARY);
        }

        uploadSupplementary($this, $this->draft, UploadedFile::fake()->create('ke-sebelas.pdf', 10))->assertSessionHasErrors('file');

        expect(SubmissionFile::count())->toBe(10);
    });

    it('menghapus berkas pendukung beserta objeknya', function () {
        $file = storedFile($this->draft, SubmissionFile::TYPE_SUPPLEMENTARY);

        $this->actingAs($this->author)->delete(route('wizard.files.destroy', [$this->draft, $file]))->assertRedirect();

        expect(SubmissionFile::count())->toBe(0);
        Storage::disk('s3')->assertMissing($file->storage_path);
    });

    it('tidak mengizinkan naskah utama dihapus, hanya diganti', function () {
        $manuscript = storedFile($this->draft);

        $this->actingAs($this->author)->delete(route('wizard.files.destroy', [$this->draft, $manuscript]))->assertForbidden();

        expect(SubmissionFile::count())->toBe(1);
        Storage::disk('s3')->assertExists($manuscript->storage_path);
    });
});

describe('urutan langkah', function () {
    it('menolak lanjut ke Metadata tanpa naskah utama', function () {
        $this->actingAs($this->author)
            ->get(route('wizard.metadata', $this->draft))
            ->assertRedirect(route('wizard.upload', $this->draft))
            ->assertSessionHasErrors('file');
    });

    it('membuka Metadata setelah naskah utama ada', function () {
        storedFile($this->draft);

        $this->actingAs($this->author)->get(route('wizard.metadata', $this->draft))->assertOk();
    });

    it('menolak unggahan sebelum persyaratan disetujui', function () {
        $fresh = Submission::factory()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);

        uploadManuscript($this, $fresh, UploadedFile::fake()->create('a.pdf', 10))->assertForbidden();
        uploadSupplementary($this, $fresh, UploadedFile::fake()->create('a.pdf', 10))->assertForbidden();

        expect(SubmissionFile::count())->toBe(0);
    });

    it('menampilkan halaman unggah dengan berkas yang sudah ada', function () {
        storedFile($this->draft);
        storedFile($this->draft, SubmissionFile::TYPE_SUPPLEMENTARY);

        $this->actingAs($this->author)
            ->get(route('wizard.upload', $this->draft))
            ->assertOk()
            ->assertSee('naskah-asli.pdf')
            ->assertSee('lampiran.pdf');
    });
});

describe('unduh', function () {
    it('mengizinkan pemilik mengunduh dengan nama aslinya', function () {
        $file = storedFile($this->draft);

        $this->actingAs($this->author)
            ->get(route('submissions.files.download', [$this->draft, $file]))
            ->assertOk()
            ->assertDownload('naskah-asli.pdf');
    });

    it('menjawab 403 bagi pengguna lain, termasuk Author jurnal yang sama dan Admin Jurnal', function () {
        $file = storedFile($this->draft);

        foreach ([userWithRole(RoleSlug::Author, $this->journal), userWithRole(RoleSlug::JournalAdmin, $this->journal)] as $other) {
            $this->actingAs($other)->get(route('submissions.files.download', [$this->draft, $file]))->assertForbidden();
        }
    });

    it('menjawab 404 bila berkas milik naskah lain, walau naskah itu juga milik pengguna ini', function () {
        $otherSubmission = Submission::factory()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);
        $foreign         = storedFile($otherSubmission);

        $this->actingAs($this->author)->get(route('submissions.files.download', [$this->draft, $foreign]))->assertNotFound();
        $this->actingAs($this->author)->delete(route('wizard.files.destroy', [$this->draft, $foreign]))->assertNotFound();
    });

    it('tetap bisa diunduh pemilik setelah naskah dikirim', function () {
        $submitted = Submission::factory()->submitted()->create(['author_id' => $this->author->id]);
        $file      = storedFile($submitted);

        $this->actingAs($this->author)->get(route('submissions.files.download', [$submitted, $file]))->assertOk();
    });

    it('menjawab 404 bila objek hilang dari penyimpanan', function () {
        $file = SubmissionFile::factory()->for($this->draft)->create(['uploaded_by' => $this->author->id]);

        $this->actingAs($this->author)->get(route('submissions.files.download', [$this->draft, $file]))->assertNotFound();
    });
});

describe('otorisasi', function () {
    it('menjawab 403 untuk pengguna lain walau datanya kosong', function () {
        $stranger = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($stranger)->post(route('wizard.files.manuscript', $this->draft), [])->assertForbidden();
        $this->actingAs($stranger)->post(route('wizard.files.supplementary', $this->draft), [])->assertForbidden();
        $this->actingAs($stranger)->get(route('wizard.upload', $this->draft))->assertForbidden();
    });

    it('mengunci unggah dan hapus setelah naskah dikirim', function () {
        $submitted = Submission::factory()->submitted()->create(['author_id' => $this->author->id]);
        $file      = storedFile($submitted, SubmissionFile::TYPE_SUPPLEMENTARY);

        uploadManuscript($this, $submitted, UploadedFile::fake()->create('a.pdf', 10))->assertForbidden();
        uploadSupplementary($this, $submitted, UploadedFile::fake()->create('a.pdf', 10))->assertForbidden();
        $this->actingAs($this->author)->delete(route('wizard.files.destroy', [$submitted, $file]))->assertForbidden();

        expect(SubmissionFile::count())->toBe(1);
        Storage::disk('s3')->assertExists($file->storage_path);
    });
});

describe('kuota penyimpanan author (temuan audit F06)', function () {
    it('menolak unggahan yang membuat total berkas author melampaui kuota', function () {
        config(['drafts.author_quota_mb' => 5]);
        SubmissionFile::factory()->create(['submission_id' => $this->draft->id, 'uploaded_by' => $this->author->id, 'file_size' => 4 * 1024 * 1024]);

        uploadSupplementary($this, $this->draft, UploadedFile::fake()->create('data.pdf', 2048, 'application/pdf'))
            ->assertSessionHasErrors('file');

        uploadSupplementary($this, $this->draft, UploadedFile::fake()->create('kecil.pdf', 500, 'application/pdf'))
            ->assertSessionHasNoErrors();
    });

    it('menerapkan kuota yang sama pada unggahan naskah utama', function () {
        config(['drafts.author_quota_mb' => 1]);

        uploadManuscript($this, $this->draft, UploadedFile::fake()->create('naskah.pdf', 2048, 'application/pdf'))
            ->assertSessionHasErrors('file');
    });
});
