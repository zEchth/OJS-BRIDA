<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal  = Journal::factory()->create();
    $this->editor   = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'          => $this->journal->id,
        'title'               => 'Irigasi Pintar Berbasis IoT',
        'abstract'            => 'Abstrak lengkap untuk reviewer.',
        'comments_for_editor' => 'Rahasia untuk editor saja.',
        'status'              => SubmissionStatus::InReview,
        'current_stage'       => 'review',
        'section_editor_id'   => $this->editor->id,
    ]);
    $this->coAuthor = SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'author_name' => 'Dr. Co Penulis', 'email' => 'co@penulis.test', 'affiliation' => 'Universitas Rahasia']);
    SubmissionLog::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $this->submission->author_id]);

    $this->round  = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
    $this->review = Review::factory()->accepted()->create(['review_round_id' => $this->round->id, 'reviewer_id' => $this->reviewer->id, 'invited_by' => $this->editor->id]);

    $this->manuscript = reviewerFile($this->submission, ['file_name' => 'naskah-buta.pdf']);
    $this->hidden     = reviewerFile($this->submission, ['file_name' => 'identitas-author.pdf', 'visible_to_reviewer' => false, 'file_type' => SubmissionFile::TYPE_SUPPLEMENTARY]);
});

function reviewerFile(Submission $submission, array $attributes = []): SubmissionFile
{
    $file = SubmissionFile::factory()->create($attributes + ['submission_id' => $submission->id, 'storage_path' => "journals/{$submission->journal_id}/submissions/{$submission->id}/".str()->uuid().'.pdf']);
    Storage::disk('s3')->put($file->storage_path, 'isi berkas');

    return $file;
}

function reviewShowUrl(object $test, ?Review $review = null): string
{
    return route('journal.review.show', [$test->journal, $review ?? $test->review]);
}

function reviewFileUrl(object $test, SubmissionFile $file, ?Review $review = null): string
{
    return route('journal.review.files.download', [$test->journal, $review ?? $test->review, $file]);
}

describe('membaca naskah', function () {
    it('menampilkan judul, abstrak, kata kunci, seksi, dan hanya berkas yang terlihat reviewer', function () {
        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))
            ->assertOk()
            ->assertSee('Irigasi Pintar Berbasis IoT')
            ->assertSee('Abstrak lengkap untuk reviewer.')
            ->assertSee('riset, teknologi, daerah')
            ->assertSee($this->submission->section->name)
            ->assertSee("Naskah utama BR-{$this->submission->id}.pdf")
            ->assertDontSee('naskah-buta.pdf')
            ->assertDontSee('identitas-author.pdf');
    });

    it('menggabungkan keterangan naskah dalam satu kartu Metadata', function () {
        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))
            ->assertSeeInOrder(['Metadata', 'Seksi', 'Jenis naskah', 'Tenggat review', 'Judul', 'Abstrak', 'Kata kunci'])
            ->assertDontSee('Ringkasan')
            ->assertDontSee('Komentar untuk editor</dt>', false)
            ->assertDontSee('Author (pengirim)');
    });

    it('tidak membocorkan author, co-author, riwayat, atau komentar untuk editor', function () {
        $author = $this->submission->author;

        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))
            ->assertOk()
            ->assertDontSee($author->name)
            ->assertDontSee($author->email)
            ->assertDontSee('Dr. Co Penulis')
            ->assertDontSee('co@penulis.test')
            ->assertDontSee('Universitas Rahasia')
            ->assertDontSee('Rahasia untuk editor saja.')
            ->assertDontSee('Naskah dikirim');
    });

    it('memperlakukan single_blind dan open seperti double_blind untuk sementara', function (string $type) {
        $this->journal->update(['review_type' => $type]);

        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))
            ->assertOk()
            ->assertDontSee($this->submission->author->name)
            ->assertDontSee('Dr. Co Penulis');
    })->with(['single_blind', 'open']);

    it('tetap terbuka setelah review dikirim', function () {
        $this->review->update(['status' => 'completed', 'submitted_at' => now()]);

        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))->assertOk();
    });

    it('menautkan judul di Review Berjalan ke halaman naskah', function () {
        $this->actingAs($this->reviewer)->get(route('journal.review.active', $this->journal))
            ->assertSee(reviewShowUrl($this), false);
    });
});

describe('akses ditolak', function () {
    it('menolak sebelum undangan diterima, setelah ditolak atau dibatalkan', function (string $state) {
        $this->review->update(['status' => $state]);

        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))->assertForbidden();
        $this->actingAs($this->reviewer)->get(reviewFileUrl($this, $this->manuscript))->assertForbidden();
    })->with(['invited', 'declined', 'cancelled']);

    it('menolak review yang diterima bila naskah tidak lagi dalam review atau ronde ditutup', function () {
        $this->submission->update(['status' => SubmissionStatus::Withdrawn]);

        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))->assertForbidden();
        $this->actingAs($this->reviewer)->get(reviewFileUrl($this, $this->manuscript))->assertForbidden();

        $this->submission->update(['status' => SubmissionStatus::InReview]);
        $this->round->update(['status' => 'closed']);
        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))->assertForbidden();
    });

    it('menolak reviewer yang perannya dinonaktifkan', function () {
        $this->reviewer->journalRoles()->update(['status' => 'inactive']);

        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))->assertForbidden();
    });

    it('memberi 404 untuk review milik reviewer lain', function () {
        $other = userWithRole(RoleSlug::Reviewer, $this->journal);

        $this->actingAs($other)->get(reviewShowUrl($this))->assertNotFound();
        $this->actingAs($other)->get(reviewFileUrl($this, $this->manuscript))->assertNotFound();
    });

    it('memberi 404 lewat URL jurnal lain', function () {
        $other = Journal::factory()->create();
        grantRole($this->reviewer, RoleSlug::Reviewer, $other);

        $this->actingAs($this->reviewer)->get(route('journal.review.show', [$other, $this->review]))->assertNotFound();
    });

    it('menolak peran selain reviewer', function (string $case) {
        $user = match ($case) {
            'SE'     => $this->editor,
            'EIC'    => userWithRole(RoleSlug::Eic, $this->journal),
            'author' => $this->submission->author,
        };

        $this->actingAs($user)->get(reviewShowUrl($this))->assertForbidden();
    })->with(['SE', 'EIC', 'author']);

    it('mengalihkan tamu ke login', function () {
        $this->get(reviewShowUrl($this))->assertRedirect(route('login'));
    });
});

describe('unduh berkas', function () {
    it('mengizinkan berkas yang terlihat reviewer', function () {
        $this->actingAs($this->reviewer)->get(reviewFileUrl($this, $this->manuscript))
            ->assertOk()->assertDownload("Naskah utama BR-{$this->submission->id}.pdf");
    });

    it('tidak meneruskan bagian apa pun dari nama asli, termasuk teks sesudah titik terakhir', function (string $original, string $extension) {
        $this->manuscript->update(['file_name' => $original]);

        $this->actingAs($this->reviewer)->get(reviewShowUrl($this))->assertDontSee('Budi');
        $this->actingAs($this->reviewer)->get(reviewFileUrl($this, $this->manuscript))
            ->assertDownload("Naskah utama BR-{$this->submission->id}.{$extension}");
    })->with([
        'ekstensi dikenal, huruf besar' => ['Artikel_Budi.DOCX', 'docx'],
        'nama sesudah titik'            => ['artikel.Budi', 'pdf'],
        'tanpa ekstensi'                => ['Artikel Budi', 'pdf'],
    ]);

    it('tetap memberi editor nama asli berkas', function () {
        $eic = userWithRole(RoleSlug::Eic, $this->journal);

        $this->actingAs($eic)->get(route('journal.editorial.submissions.files.download', [$this->journal, $this->submission, $this->manuscript]))
            ->assertDownload('naskah-buta.pdf');
    });

    it('melarang berkas yang tidak terlihat reviewer dan berkas di luar tahap submission', function () {
        $reviewStage = reviewerFile($this->submission, ['file_stage' => 'review']);

        $this->actingAs($this->reviewer)->get(reviewFileUrl($this, $this->hidden))->assertForbidden();
        $this->actingAs($this->reviewer)->get(reviewFileUrl($this, $reviewStage))->assertForbidden();
    });

    it('memberi 404 untuk berkas naskah lain walau terlihat reviewer', function () {
        $otherSubmission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);
        $foreign         = reviewerFile($otherSubmission);

        $this->actingAs($this->reviewer)->get(reviewFileUrl($this, $foreign))->assertNotFound();
    });
});
