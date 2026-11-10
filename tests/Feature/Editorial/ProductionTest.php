<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Support\ProductionPanel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal   = Journal::factory()->create();
    $this->sectionEd = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic       = userWithRole(RoleSlug::Eic, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InProduction,
        'current_stage'     => 'production',
        'section_editor_id' => $this->sectionEd->id,
        'keywords'          => ['air', 'banjir', 'kota'],
    ]);
});

function galleyUrl(object $test, string $name = 'galleys.store', mixed ...$extra): string
{
    return route("journal.editorial.production.{$name}", [$test->journal, $test->submission, ...$extra]);
}

function pdfUpload(string $name = 'artikel.pdf', int $kb = 100): UploadedFile
{
    return UploadedFile::fake()->create($name, $kb, 'application/pdf');
}

function storedGalley(object $test, array $attributes = []): ProductionFile
{
    $path = "journals/{$test->journal->id}/submissions/{$test->submission->id}/".str()->uuid().'.pdf';
    Storage::disk('s3')->put($path, 'isi pdf');

    return ProductionFile::factory()->create($attributes + ['submission_id' => $test->submission->id, 'storage_path' => $path, 'file_name' => 'lama.pdf', 'label' => 'PDF']);
}

function validMetadata(array $overrides = []): array
{
    return $overrides + [
        'keywords'    => 'air, banjir',
        'language'    => 'id',
        'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
        'doi'         => '',
    ];
}

it('menampilkan tab Produksi di samping Copyediting dan Riwayat review', function () {
    ReviewRound::factory()->closed()->create(['submission_id' => $this->submission->id]);

    foreach ([
        [$this->eic, route('journal.editorial.submissions.show', [$this->journal, $this->submission])],
        [$this->sectionEd, route('journal.editorial.assigned.show', [$this->journal, $this->submission])],
    ] as [$user, $url]) {
        $this->actingAs($user)->get($url)->assertOk()
            ->assertSee('Produksi')->assertSee('Copyediting')->assertSee('Riwayat review')
            ->assertSee('Belum siap dijadwalkan')->assertSee('Unggah galley PDF');
    }
});

it('tidak menampilkan tab Produksi selama naskah belum di production', function () {
    $this->submission->update(['status' => SubmissionStatus::InCopyediting]);

    $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
        ->assertOk()->assertDontSee('Belum siap dijadwalkan');
});

it('menyimpan galley PDF di S3 dengan label bawaan, log, dan kembali ke tab Produksi', function () {
    $this->actingAs($this->sectionEd)->post(galleyUrl($this), ['file' => pdfUpload()])
        ->assertRedirect(route('journal.editorial.assigned.show', [$this->journal, $this->submission]).'#produksi')
        ->assertSessionHasNoErrors();

    $galley = ProductionFile::firstOrFail();

    expect($galley->submission_id)->toBe($this->submission->id)
        ->and($galley->file_type)->toBe('pdf')
        ->and($galley->label)->toBe('PDF')
        ->and($galley->file_name)->toBe('artikel.pdf')
        ->and($galley->is_public)->toBeTrue()
        ->and($galley->uploaded_by)->toBe($this->sectionEd->id)
        ->and($galley->storage_path)->toStartWith("journals/{$this->journal->id}/submissions/{$this->submission->id}/");

    Storage::disk('s3')->assertExists($galley->storage_path);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'production_galley_added']);
});

it('mengarahkan EIC kembali ke Semua Naskah pada tab Produksi', function () {
    $this->actingAs($this->eic)->post(galleyUrl($this), ['file' => pdfUpload(), 'label' => 'PDF Inggris'])
        ->assertRedirect(route('journal.editorial.submissions.show', [$this->journal, $this->submission]).'#produksi');

    expect(ProductionFile::first()->label)->toBe('PDF Inggris');
});

it('mengganti galley yang ada dan menghapus berkas lamanya', function () {
    $old     = storedGalley($this);
    $oldPath = $old->storage_path;

    $this->actingAs($this->sectionEd)->post(galleyUrl($this), ['file' => pdfUpload('baru.pdf'), 'replace_id' => $old->id])
        ->assertSessionHasNoErrors();

    $fresh = $old->fresh();

    expect(ProductionFile::count())->toBe(1)
        ->and($fresh->file_name)->toBe('baru.pdf')
        ->and($fresh->label)->toBe('PDF');
    Storage::disk('s3')->assertMissing($oldPath);
    Storage::disk('s3')->assertExists($fresh->storage_path);
});

it('menolak mengganti galley yang bukan milik naskah ini', function () {
    $other = ProductionFile::factory()->create();

    $this->actingAs($this->sectionEd)->post(galleyUrl($this), ['file' => pdfUpload(), 'replace_id' => $other->id])
        ->assertSessionHasErrors('replace_id');

    expect(ProductionFile::count())->toBe(1);
});

it('menolak berkas yang bukan PDF atau terlalu besar', function (callable $make) {
    $this->actingAs($this->sectionEd)->post(galleyUrl($this), ['file' => $make()])->assertSessionHasErrors('file');

    expect(ProductionFile::count())->toBe(0);
})->with([
    'docx'  => [fn () => UploadedFile::fake()->create('artikel.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
    'exe'   => [fn () => UploadedFile::fake()->create('artikel.exe', 10, 'application/octet-stream')],
    'besar' => [fn () => UploadedFile::fake()->create('artikel.pdf', 20481, 'application/pdf')],
]);

it('membatasi jumlah galley', function () {
    foreach (range(1, 5) as $i) {
        storedGalley($this);
    }

    $this->actingAs($this->sectionEd)->post(galleyUrl($this), ['file' => pdfUpload()])->assertSessionHasErrors('file');

    expect(ProductionFile::count())->toBe(5);
});

it('menghapus galley beserta berkasnya dan mencatat log', function () {
    $galley = storedGalley($this);

    $this->actingAs($this->sectionEd)->delete(galleyUrl($this, 'galleys.destroy', $galley))->assertSessionHasNoErrors();

    expect(ProductionFile::count())->toBe(0);
    Storage::disk('s3')->assertMissing($galley->storage_path);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'production_galley_removed']);
});

it('tidak menghapus galley naskah lain lewat URL naskah ini', function () {
    $foreign = ProductionFile::factory()->create();

    $this->actingAs($this->sectionEd)->delete(galleyUrl($this, 'galleys.destroy', $foreign))->assertNotFound();

    expect(ProductionFile::find($foreign->id))->not->toBeNull();
});

it('mengunduh galley lewat controller bagi SE dan EIC', function () {
    $galley = storedGalley($this);

    foreach ([$this->sectionEd, $this->eic] as $user) {
        $this->actingAs($user)->get(galleyUrl($this, 'galleys.download', $galley))->assertOk()->assertDownload('lama.pdf');
    }

    $foreign = ProductionFile::factory()->create();
    $this->actingAs($this->eic)->get(galleyUrl($this, 'galleys.download', $foreign))->assertNotFound();
});

it('menolak pihak yang tidak berwenang untuk semua aksi production', function (string $actor) {
    $galley = storedGalley($this);

    $user = match ($actor) {
        'other-section-editor' => userWithRole(RoleSlug::SectionEditor, $this->journal),
        'copy-editor'          => userWithRole(RoleSlug::CopyEditor, $this->journal),
        'journal-admin'        => userWithRole(RoleSlug::JournalAdmin, $this->journal),
        'author'               => $this->submission->author,
        'eic-other-journal'    => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    $this->actingAs($user)->post(galleyUrl($this), ['file' => pdfUpload()])->assertForbidden();
    $this->actingAs($user)->delete(galleyUrl($this, 'galleys.destroy', $galley))->assertForbidden();
    $this->actingAs($user)->get(galleyUrl($this, 'galleys.download', $galley))->assertForbidden();
    $this->actingAs($user)->put(galleyUrl($this, 'metadata.update'), validMetadata())->assertForbidden();

    expect(ProductionFile::count())->toBe(1)->and(ArticleMetadata::count())->toBe(0);
})->with(['other-section-editor', 'copy-editor', 'journal-admin', 'author', 'eic-other-journal']);

it('menolak EIC yang menulis naskah itu sendiri', function () {
    SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $this->eic->id]);

    $this->actingAs($this->eic)->post(galleyUrl($this), ['file' => pdfUpload()])->assertForbidden();
});

it('mengunci perubahan setelah artikel terbit dan menolak sebelum production', function (SubmissionStatus $status, bool $allowed) {
    $this->submission->update(['status' => $status]);

    $response = $this->actingAs($this->sectionEd)->post(galleyUrl($this), ['file' => pdfUpload()]);

    $allowed ? $response->assertSessionHasNoErrors() : $response->assertForbidden();
})->with([
    'in_production'  => [SubmissionStatus::InProduction, true],
    'scheduled'      => [SubmissionStatus::Scheduled, true],
    'published'      => [SubmissionStatus::Published, false],
    'in_copyediting' => [SubmissionStatus::InCopyediting, false],
]);

it('tetap mengizinkan melihat dan mengunduh galley setelah terbit', function () {
    $galley = storedGalley($this);
    $this->submission->update(['status' => SubmissionStatus::Published]);

    $this->actingAs($this->sectionEd)->get(galleyUrl($this, 'galleys.download', $galley))->assertOk();
    $this->actingAs($this->sectionEd)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertOk()->assertDontSee('Unggah galley PDF');
});

it('menyimpan metadata artikel dan mencatat log', function () {
    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata([
        'references_text' => "Rujukan satu.\nRujukan dua.",
        'doi'             => '10.12345/jti.2026.0001',
    ]))->assertSessionHasNoErrors();

    $meta = ArticleMetadata::firstOrFail();

    expect($meta->submission_id)->toBe($this->submission->id)
        ->and($meta->keywords)->toBe('air, banjir')
        ->and($meta->language)->toBe('id')
        ->and($meta->license_url)->toBe('https://creativecommons.org/licenses/by/4.0/')
        ->and($meta->references_text)->toBe("Rujukan satu.\nRujukan dua.")
        ->and($meta->doi)->toBe('10.12345/jti.2026.0001')
        ->and($meta->doi_status)->toBe('none');

    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'production_metadata_saved']);
});

it('memperbarui metadata yang ada tanpa membuat baris ganda', function () {
    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata());
    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata(['language' => 'en']));

    expect(ArticleMetadata::count())->toBe(1)->and(ArticleMetadata::first()->language)->toBe('en');
});

it('mengisi kata kunci formulir dari kata kunci naskah bila metadata belum ada', function () {
    $this->actingAs($this->sectionEd)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertSee('air, banjir, kota');
});

it('memvalidasi bahasa, lisensi, dan format DOI', function (array $payload, string $field) {
    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), $payload + validMetadata())->assertSessionHasErrors($field);

    expect(ArticleMetadata::count())->toBe(0);
})->with([
    'bahasa'           => [['language' => 'xx'], 'language'],
    'lisensi'          => [['license_url' => 'https://example.com/lisensi'], 'license_url'],
    'doi tanpa prefix' => [['doi' => 'jti.2026.0001'], 'doi'],
    'doi berspasi'     => [['doi' => '10.12345/jti 2026'], 'doi'],
]);

it('menolak DOI yang sudah dipakai artikel lain tetapi mengizinkan DOI milik sendiri', function () {
    ArticleMetadata::factory()->withDoi('10.12345/jti.2026.0001')->create();

    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata(['doi' => '10.12345/jti.2026.0001']))
        ->assertSessionHasErrors('doi');

    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata(['doi' => '10.12345/jti.2026.0002']))->assertSessionHasNoErrors();
    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata(['doi' => '10.12345/jti.2026.0002', 'language' => 'en']))->assertSessionHasNoErrors();
});

it('tidak mengubah DOI yang sudah terdaftar di Crossref', function () {
    ArticleMetadata::factory()->registered('10.12345/jti.2026.0009')->create(['submission_id' => $this->submission->id]);

    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata(['doi' => '10.12345/lain.0001']))
        ->assertSessionHasNoErrors();

    expect(ArticleMetadata::first()->doi)->toBe('10.12345/jti.2026.0009');
});

it('menurunkan kesiapan dijadwalkan dari data tanpa status baru', function () {
    expect(ProductionPanel::readiness($this->submission)['ready'])->toBeFalse();

    storedGalley($this);
    expect(ProductionPanel::readiness($this->submission)['ready'])->toBeFalse();

    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata(['doi' => '']));
    expect(ProductionPanel::readiness($this->submission->fresh())['ready'])->toBeFalse();

    ProductionProof::factory()->approved()->create(['submission_id' => $this->submission->id]);
    $readiness = ProductionPanel::readiness($this->submission->fresh());

    expect($readiness['ready'])->toBeTrue()
        ->and(collect($readiness['checks'])->every(fn ($check) => $check['ok']))->toBeTrue()
        ->and($this->submission->fresh()->status)->toBe(SubmissionStatus::InProduction);

    $this->actingAs($this->sectionEd)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertSee('Siap dijadwalkan');
});

it('tidak menganggap siap bila galley dihapus atau metadata wajib kosong', function () {
    $galley = storedGalley($this);
    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata(['license_url' => '']));

    expect(ProductionPanel::readiness($this->submission->fresh())['ready'])->toBeFalse();

    $this->actingAs($this->sectionEd)->put(galleyUrl($this, 'metadata.update'), validMetadata());
    expect(ProductionPanel::readiness($this->submission->fresh())['ready'])->toBeFalse();

    ProductionProof::factory()->revised()->create(['submission_id' => $this->submission->id]);
    expect(ProductionPanel::readiness($this->submission->fresh())['ready'])->toBeTrue();

    $this->actingAs($this->sectionEd)->delete(galleyUrl($this, 'galleys.destroy', $galley));
    expect(ProductionPanel::readiness($this->submission->fresh())['ready'])->toBeFalse();
});

it('menampilkan berkas copyediting dan galley di panel Berkas detail naskah', function () {
    storedGalley($this, ['file_name' => 'artikel-final.pdf', 'label' => 'PDF Inggris']);
    SubmissionFile::factory()->create(['submission_id' => $this->submission->id, 'file_stage' => 'copyedit', 'file_type' => 'copyedited', 'file_name' => 'hasil-sunting.docx', 'uploaded_by' => $this->sectionEd->id]);

    foreach ([
        [$this->eic, route('journal.editorial.submissions.show', [$this->journal, $this->submission])],
        [$this->sectionEd, route('journal.editorial.assigned.show', [$this->journal, $this->submission])],
    ] as [$user, $url]) {
        $this->actingAs($user)->get($url)->assertOk()
            ->assertSee('Lihat berkas (2)')
            ->assertSee('hasil-sunting.docx')->assertSee('Copyediting · Hasil sunting')
            ->assertSee('artikel-final.pdf')->assertSee('Galley · PDF Inggris');
    }
});
