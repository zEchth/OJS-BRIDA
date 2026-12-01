<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal  = Journal::factory()->create();
    $this->eic      = userWithRole(RoleSlug::Eic, $this->journal);
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);
    $this->section  = Section::factory()->for($this->journal)->create();
    $this->section->editors()->attach($this->editor->id);
    $this->submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'section_id' => $this->section->id]);

    $this->manuscript = forwardFile($this, 'naskah-budi.pdf', ['file_type' => SubmissionFile::TYPE_MANUSCRIPT, 'visible_to_reviewer' => true]);
    $this->data       = forwardFile($this, 'data-budi.csv');
    $this->letter     = forwardFile($this, 'surat-etik-budi.pdf');
    $this->tool       = forwardFile($this, 'instrumen-budi.docx');
});

function forwardFile(object $test, string $name, array $attributes = []): SubmissionFile
{
    $file = SubmissionFile::factory()->create($attributes + [
        'submission_id'       => $test->submission->id,
        'file_stage'          => SubmissionFile::STAGE_SUBMISSION,
        'file_type'           => SubmissionFile::TYPE_SUPPLEMENTARY,
        'visible_to_reviewer' => false,
        'file_name'           => $name,
    ]);
    Storage::disk($file->disk)->put($file->storage_path, 'isi');

    return $file;
}

function forwardToReview(object $test, array $ids)
{
    return $test->actingAs($test->eic)->post(
        route('journal.editorial.submissions.send-to-review', [$test->journal, $test->submission]),
        ['section_editor_id' => $test->editor->id, 'confirm_anonymized' => '1', 'forward_supplementary_ids' => $ids]
    );
}

function forwardRoundReview(object $test): Review
{
    $round = ReviewRound::factory()->create(['submission_id' => $test->submission->id]);

    return Review::factory()->accepted()->create(['review_round_id' => $round->id, 'reviewer_id' => $test->reviewer->id, 'invited_by' => $test->editor->id]);
}

function supplementVisibility(SubmissionFile ...$files): array
{
    return array_map(fn (SubmissionFile $file) => $file->fresh()->visible_to_reviewer, $files);
}

function supplementHideUrl(object $test, SubmissionFile $file, ?Submission $submission = null): string
{
    return route('journal.editorial.assigned.files.hide', [$test->journal, $submission ?? $test->submission, $file]);
}

describe('EIC meneruskan berkas pendukung', function () {
    it('menampilkan pilihan tanpa satu pun tercentang', function () {
        $html = $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertSee('Berkas pendukung untuk reviewer')
            ->getContent();

        // Tiga berkas pendukung saja (naskah utama tidak ikut ditawarkan), tanpa satu pun tercentang
        preg_match_all('/<input[^>]*name="forward_supplementary_ids\[\]"[^>]*>/', $html, $boxes);

        expect($boxes[0])->toHaveCount(3)
            ->and(implode('', $boxes[0]))->not->toMatch('/\schecked[\s=>]/');
    });

    it('bawaannya tidak meneruskan berkas pendukung apa pun', function () {
        forwardToReview($this, [])->assertSessionHasNoErrors();

        expect(supplementVisibility($this->manuscript, $this->data, $this->letter, $this->tool))->toBe([true, false, false, false])
            ->and(SubmissionLog::where('action', 'sent_to_review')->sole()->meta)->not->toHaveKey('forwarded_supplementary_ids');
    });

    it('meneruskan hanya yang dipilih dan memberi reviewer nama netral bernomor tetap', function () {
        forwardToReview($this, [$this->data->id, $this->tool->id])->assertSessionHasNoErrors();

        expect(supplementVisibility($this->manuscript, $this->data, $this->letter, $this->tool))->toBe([true, true, false, true])
            ->and(SubmissionLog::where('action', 'sent_to_review')->sole()->meta['forwarded_supplementary_ids'])->toBe([$this->data->id, $this->tool->id]);

        $review = forwardRoundReview($this);
        $number = $this->submission->id;

        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$this->journal, $review]))
            ->assertSee("Berkas pendukung 1 BR-{$number}.csv")
            ->assertSee("Berkas pendukung 3 BR-{$number}.docx")
            ->assertDontSee('budi')
            ->assertDontSee("Berkas pendukung 2 BR-{$number}");

        foreach ([[$this->data, "Berkas pendukung 1 BR-{$number}.csv"], [$this->tool, "Berkas pendukung 3 BR-{$number}.docx"]] as [$file, $name]) {
            $this->get(route('journal.review.files.download', [$this->journal, $review, $file]))->assertOk()->assertDownload($name);
        }

        $this->get(route('journal.review.files.download', [$this->journal, $review, $this->letter]))->assertForbidden();
    });

    it('menolak pilihan di luar berkas pendukung naskah ini tanpa mengubah apa pun', function (string $case) {
        $other = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);
        $id    = match ($case) {
            'naskah utama' => $this->manuscript->id,
            'naskah lain'  => forwardFile($this, 'asing.csv', ['submission_id' => $other->id])->id,
        };

        forwardToReview($this, [$this->data->id, $id])->assertSessionHasErrors('forward_supplementary_ids');

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Submitted)
            ->and(supplementVisibility($this->manuscript, $this->data))->toBe([true, false])
            ->and(SubmissionFile::find($id)->visible_to_reviewer)->toBe($case === 'naskah utama');
    })->with(['naskah utama', 'naskah lain']);

    it('tidak mengubah pilihan bila naskah sudah diputuskan', function () {
        forwardToReview($this, [$this->data->id]);
        forwardToReview($this, [$this->letter->id])->assertSessionHasErrors('screening');

        expect(supplementVisibility($this->data, $this->letter))->toBe([true, false]);
    });
});

describe('Section Editor menyembunyikan berkas pendukung', function () {
    beforeEach(function () {
        forwardToReview($this, [$this->data->id, $this->tool->id]);
        $this->review = forwardRoundReview($this);
        $this->submission->refresh();
    });

    it('menampilkan tombol hanya pada berkas pendukung yang terlihat', function () {
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $this->submission]))
            ->assertSee('Terlihat reviewer')
            ->assertSee(supplementHideUrl($this, $this->data), false)
            ->assertDontSee(supplementHideUrl($this, $this->letter), false)
            ->assertDontSee(supplementHideUrl($this, $this->manuscript), false);

        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
            ->assertDontSee(supplementHideUrl($this, $this->data), false);
    });

    it('menutup akses reviewer tanpa menggeser nomor berkas lain', function () {
        $this->actingAs($this->editor)->post(supplementHideUrl($this, $this->data))->assertSessionHasNoErrors()->assertRedirect();

        expect(supplementVisibility($this->data, $this->tool))->toBe([false, true]);

        $this->actingAs($this->reviewer)->get(route('journal.review.files.download', [$this->journal, $this->review, $this->data]))->assertForbidden();
        $this->get(route('journal.review.show', [$this->journal, $this->review]))
            ->assertSee("Berkas pendukung 3 BR-{$this->submission->id}.docx")
            ->assertDontSee("Berkas pendukung 1 BR-{$this->submission->id}");
    });

    it('menolak naskah utama dan berkas naskah lain', function () {
        $other   = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);
        $foreign = forwardFile($this, 'asing.csv', ['submission_id' => $other->id, 'visible_to_reviewer' => true]);

        $this->actingAs($this->editor)->post(supplementHideUrl($this, $this->manuscript))->assertNotFound();
        $this->actingAs($this->editor)->post(supplementHideUrl($this, $foreign))->assertNotFound();

        expect(supplementVisibility($this->manuscript, $foreign))->toBe([true, true]);
    });

    it('hanya untuk Section Editor yang bertugas', function () {
        $stranger = userWithRole(RoleSlug::SectionEditor, $this->journal);

        $this->actingAs($stranger)->post(supplementHideUrl($this, $this->data))->assertForbidden();
        $this->actingAs($this->reviewer)->post(supplementHideUrl($this, $this->data))->assertForbidden();
        $this->actingAs($this->eic)->post(supplementHideUrl($this, $this->data))->assertForbidden();

        expect(supplementVisibility($this->data))->toBe([true]);
    });
});
