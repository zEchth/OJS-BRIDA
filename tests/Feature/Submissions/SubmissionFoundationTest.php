<?php

use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Database\QueryException;

describe('model naskah', function () {
    it('menampilkan Submission ID sebagai BR-{id}', function () {
        $submission = Submission::factory()->create();

        expect($submission->display_id)->toBe('BR-'.$submission->id);
    });

    it('membuat draft dengan seksi dan jenis naskah dari jurnal yang sama', function () {
        $submission = Submission::factory()->create();

        expect($submission->status)->toBe(SubmissionStatus::Draft)
            ->and($submission->isDraft())->toBeTrue()
            ->and($submission->section->journal_id)->toBe($submission->journal_id)
            ->and($submission->manuscriptType->journal_id)->toBe($submission->journal_id);
    });

    it('menolak seksi dari jurnal lain lewat factory (FK komposit)', function () {
        Submission::factory()->create(['section_id' => Section::factory()->create()->id]);
    })->throws(QueryException::class);

    it('menyediakan state terkirim dengan tahap Screening dan tenggat', function () {
        $submission = Submission::factory()->submitted()->create();

        expect($submission->status)->toBe(SubmissionStatus::Submitted)
            ->and($submission->current_stage)->toBe('screening')
            ->and($submission->due_at)->not->toBeNull()
            ->and($submission->submitted_at)->not->toBeNull();
    });

    it('mendukung draft tanpa judul', function () {
        $submission = Submission::factory()->untitled()->create();

        expect($submission->title)->toBe('');
    });
});

describe('kolom kata kunci', function () {
    it('menyimpan dan membaca kata kunci sebagai array', function () {
        $submission = Submission::factory()->create(['keywords' => ['energi', 'desa', 'surya']]);

        expect($submission->fresh()->keywords)->toBe(['energi', 'desa', 'surya']);
    });

    it('boleh kosong saat draft', function () {
        expect(Submission::factory()->create()->fresh()->keywords)->toBeNull();
    });
});

describe('relasi', function () {
    it('menghubungkan pemilik, penulis berurutan, berkas, dan log', function () {
        $submission = Submission::factory()->create();

        SubmissionAuthor::factory()->for($submission)->create(['author_order' => 2, 'author_name' => 'Kedua']);
        SubmissionAuthor::factory()->for($submission)->corresponding()->create(['author_order' => 1, 'author_name' => 'Pertama']);
        SubmissionFile::factory()->for($submission)->create(['uploaded_by' => $submission->author_id]);
        SubmissionLog::factory()->for($submission)->create();

        expect($submission->author)->toBeInstanceOf(User::class)
            ->and($submission->contributors->pluck('author_name')->all())->toBe(['Pertama', 'Kedua'])
            ->and($submission->contributors->first()->is_corresponding)->toBeTrue()
            ->and($submission->files)->toHaveCount(1)
            ->and($submission->logs)->toHaveCount(1)
            ->and($submission->journal->submissions()->count())->toBe(1);
    });

    it('menghapus penulis, berkas, dan log bersama naskah (cascade)', function () {
        $submission = Submission::factory()->create();
        SubmissionAuthor::factory()->for($submission)->create();
        SubmissionFile::factory()->for($submission)->create(['uploaded_by' => $submission->author_id]);
        SubmissionLog::factory()->for($submission)->create();

        $submission->delete();

        expect(SubmissionAuthor::count())->toBe(0)
            ->and(SubmissionFile::count())->toBe(0)
            ->and(SubmissionLog::count())->toBe(0);
    });
});

it('menolak jenis naskah dari jurnal lain lewat factory (FK komposit)', function () {
    Submission::factory()->create(['manuscript_type_id' => ManuscriptType::factory()->for(Journal::factory())->create()->id]);
})->throws(QueryException::class);
