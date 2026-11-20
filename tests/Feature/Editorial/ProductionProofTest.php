<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\Submission;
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
    ]);
    $this->author = $this->submission->author;
});

function proofGalley(object $test): ProductionFile
{
    $path = "journals/{$test->journal->id}/submissions/{$test->submission->id}/".str()->uuid().'.pdf';
    Storage::disk('s3')->put($path, 'isi pdf');

    return ProductionFile::factory()->create(['submission_id' => $test->submission->id, 'storage_path' => $path, 'file_name' => 'final.pdf']);
}

function sendProofUrl(object $test): string
{
    return route('journal.editorial.production.proof.send', [$test->journal, $test->submission]);
}

function respondProofUrl(object $test): string
{
    return route('submissions.proof.respond', $test->submission);
}

it('mengirim galley ke author sekali, menotifikasi author, dan mencatat log', function () {
    proofGalley($this);

    $this->actingAs($this->sectionEd)->post(sendProofUrl($this), ['sent_notes' => 'Mohon cek nama penulis.'])
        ->assertSessionHasNoErrors();

    $proof = ProductionProof::firstOrFail();
    expect($proof->sent_by)->toBe($this->sectionEd->id)->and($proof->sent_notes)->toBe('Mohon cek nama penulis.')->and($proof->response)->toBeNull();
    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->author->id, 'submission_id' => $this->submission->id, 'type' => 'proof_sent']);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'production_proof_sent']);

    $this->actingAs($this->sectionEd)->post(sendProofUrl($this))->assertForbidden();
    expect(ProductionProof::count())->toBe(1);
});

it('menolak pengiriman tanpa galley PDF', function () {
    $this->actingAs($this->sectionEd)->post(sendProofUrl($this))->assertSessionHasErrors('production');

    expect(ProductionProof::count())->toBe(0);
});

it('hanya EIC dan Section Editor yang bertugas yang boleh mengirim galley', function (string $who) {
    proofGalley($this);

    $user = match ($who) {
        'eic'             => $this->eic,
        'author'          => $this->author,
        'other-se'        => userWithRole(RoleSlug::SectionEditor, $this->journal),
        'copy-editor'     => userWithRole(RoleSlug::CopyEditor, $this->journal),
        'eic-other-journ' => userWithRole(RoleSlug::Eic, Journal::factory()->create()),
    };

    $response = $this->actingAs($user)->post(sendProofUrl($this));

    if ($who === 'eic') {
        $response->assertSessionHasNoErrors();
        expect(ProductionProof::count())->toBe(1);

        return;
    }

    $response->assertForbidden();
    expect(ProductionProof::count())->toBe(0);
})->with(['eic', 'author', 'other-se', 'copy-editor', 'eic-other-journ']);

it('mengunci galley selagi author memeriksa dan setelah disetujui', function (string $state) {
    $galley  = proofGalley($this);
    $factory = ProductionProof::factory();
    ($state === 'approved' ? $factory->approved() : $factory)->create(['submission_id' => $this->submission->id]);

    $this->actingAs($this->sectionEd)->post(route('journal.editorial.production.galleys.store', [$this->journal, $this->submission]), [
        'file' => UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors();
    $this->actingAs($this->sectionEd)->delete(route('journal.editorial.production.galleys.destroy', [$this->journal, $this->submission, $galley]))
        ->assertSessionHasErrors('production');

    expect(ProductionFile::count())->toBe(1)->and($galley->fresh()->file_name)->toBe('final.pdf');
})->with(['pending', 'approved']);

it('menandai perbaikan dikerjakan saat galley diganti setelah author meminta perbaikan', function () {
    $galley = proofGalley($this);
    $proof  = ProductionProof::factory()->changesRequested()->create(['submission_id' => $this->submission->id]);

    expect($proof->fresh()->needsCorrection())->toBeTrue();

    $this->actingAs($this->sectionEd)->post(route('journal.editorial.production.galleys.store', [$this->journal, $this->submission]), [
        'file'       => UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf'),
        'replace_id' => $galley->id,
    ])->assertSessionHasNoErrors();

    expect($proof->fresh()->revised_at)->not->toBeNull()->and($proof->fresh()->isResolved())->toBeTrue();
});

it('author menyetujui galley sekali dan jawaban final', function () {
    proofGalley($this);
    $proof = ProductionProof::factory()->create(['submission_id' => $this->submission->id, 'sent_by' => $this->sectionEd->id]);

    $this->actingAs($this->author)->post(respondProofUrl($this), ['proof_response' => 'approved'])
        ->assertRedirect(route('submissions.show', $this->submission))->assertSessionHasNoErrors();

    expect($proof->fresh()->response)->toBe('approved')->and($proof->fresh()->responded_at)->not->toBeNull();
    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->sectionEd->id, 'type' => 'proof_responded']);
    $this->assertDatabaseHas('submission_logs', ['submission_id' => $this->submission->id, 'action' => 'production_proof_responded']);

    $this->actingAs($this->author)->post(respondProofUrl($this), ['proof_response' => 'changes_requested', 'proof_response_notes' => 'Ubah'])->assertForbidden();
    expect($proof->fresh()->response)->toBe('approved');
});

it('author yang meminta perbaikan wajib menulis catatan', function () {
    proofGalley($this);
    $proof = ProductionProof::factory()->create(['submission_id' => $this->submission->id]);

    $this->actingAs($this->author)->post(respondProofUrl($this), ['proof_response' => 'changes_requested'])->assertSessionHasErrors('proof_response_notes');
    expect($proof->fresh()->response)->toBeNull();

    $this->actingAs($this->author)->post(respondProofUrl($this), ['proof_response' => 'changes_requested', 'proof_response_notes' => 'Judul salah ketik.'])->assertSessionHasNoErrors();
    expect($proof->fresh()->response)->toBe('changes_requested')->and($proof->fresh()->response_notes)->toBe('Judul salah ketik.');
});

it('menolak jawaban dari bukan pemilik naskah atau saat belum ada galley dikirim', function () {
    $stranger = userWithRole(RoleSlug::Eic, $this->journal);

    $this->actingAs($this->author)->post(respondProofUrl($this), ['proof_response' => 'approved'])->assertForbidden();

    ProductionProof::factory()->create(['submission_id' => $this->submission->id]);
    $this->actingAs($stranger)->post(respondProofUrl($this), ['proof_response' => 'approved'])->assertForbidden();
    $this->actingAs($this->sectionEd)->post(respondProofUrl($this), ['proof_response' => 'approved'])->assertForbidden();

    expect(ProductionProof::first()->response)->toBeNull();
});

it('author mengunduh galley yang dikirim, dan orang lain tidak bisa', function () {
    $galley = proofGalley($this);
    $url    = route('submissions.proof-files.download', [$this->submission, $galley]);

    $this->actingAs($this->author)->get($url)->assertForbidden();

    ProductionProof::factory()->create(['submission_id' => $this->submission->id]);

    $this->actingAs($this->author)->get($url)->assertOk()->assertDownload('final.pdf');
    $this->actingAs(userWithRole(RoleSlug::Eic, $this->journal))->get($url)->assertForbidden();

    $foreign = ProductionFile::factory()->create();
    $this->actingAs($this->author)->get(route('submissions.proof-files.download', [$this->submission, $foreign]))->assertNotFound();
});

it('menampilkan panel pemeriksaan di detail naskah author dan di tab Produksi editor', function () {
    proofGalley($this);

    $this->actingAs($this->author)->get(route('submissions.show', $this->submission))->assertOk()->assertDontSee('Pemeriksaan galley');
    $this->actingAs($this->sectionEd)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertOk()->assertSee('Pemeriksaan author')->assertSee('Kirim ke author')->assertSee('Galley sudah diperiksa author');

    ProductionProof::factory()->create(['submission_id' => $this->submission->id, 'sent_by' => $this->sectionEd->id]);

    $this->actingAs($this->author)->get(route('submissions.show', $this->submission))->assertOk()->assertSee('Pemeriksaan galley')->assertSee('Kirim jawaban');
    $this->actingAs($this->sectionEd)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
        ->assertOk()->assertSee('Menunggu author')->assertDontSee('Kirim ke author');
});
