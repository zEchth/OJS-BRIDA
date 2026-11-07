<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal    = Journal::factory()->create();
    $this->eic        = userWithRole(RoleSlug::Eic, $this->journal);
    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'            => $this->journal->id,
        'title'                 => 'Irigasi Pintar Berbasis IoT',
        'abstract'              => 'Abstrak lengkap untuk EIC.',
        'comments_for_editor'   => 'Mohon perhatikan lampiran data.',
        'requirements_snapshot' => [['content' => 'Naskah orisinal', 'is_required' => true]],
    ]);
});

function editorialShowUrl(object $test, ?Submission $submission = null): string
{
    return route('journal.editorial.submissions.show', [$test->journal, $submission ?? $test->submission]);
}

function editorialFile(object $test, array $attributes = [], ?Submission $submission = null): SubmissionFile
{
    $submission ??= $test->submission;
    $file = SubmissionFile::factory()->create($attributes + ['submission_id' => $submission->id, 'storage_path' => "journals/{$submission->journal_id}/submissions/{$submission->id}/".str()->uuid().'.pdf']);
    Storage::disk('s3')->put($file->storage_path, 'isi berkas');

    return $file;
}

describe('detail', function () {
    it('menampilkan data lengkap naskah termasuk komentar untuk editor dan persyaratan', function () {
        SubmissionAuthor::factory()->create(['submission_id' => $this->submission->id, 'author_name' => 'Dr. Co Author', 'email' => 'co@example.test']);

        $this->actingAs($this->eic)->get(editorialShowUrl($this))
            ->assertOk()
            ->assertSee('Irigasi Pintar Berbasis IoT')
            ->assertSee('Abstrak lengkap untuk EIC.')
            ->assertSee('riset, teknologi, daerah')
            ->assertSee('Mohon perhatikan lampiran data.')
            ->assertSee('Dr. Co Author')
            ->assertSee($this->submission->author->email)
            ->assertSee('Naskah orisinal')
            ->assertSee($this->submission->section->name);
    });

    it('menampilkan riwayat dengan pelaku untuk EIC', function () {
        $actor = $this->submission->author;
        SubmissionLog::factory()->create(['submission_id' => $this->submission->id, 'user_id' => $actor->id]);

        $this->actingAs($this->eic)->get(editorialShowUrl($this))
            ->assertSee('Naskah dikirim')
            ->assertSee($actor->name);
    });

    it('menolak draft, non-EIC, dan EIC jurnal lain', function (string $case) {
        $user = match ($case) {
            'author pemilik'  => $this->submission->author,
            'section editor'  => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'admin jurnal'    => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'admin sistem'    => userWithRole(RoleSlug::SystemAdmin),
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic),
            'EIC nonaktif'    => userWithRole(RoleSlug::Eic, $this->journal, 'inactive'),
        };

        $this->actingAs($user)->get(editorialShowUrl($this))->assertForbidden();
    })->with(['author pemilik', 'section editor', 'admin jurnal', 'admin sistem', 'EIC jurnal lain', 'EIC nonaktif']);

    it('menolak naskah draft', function () {
        $draft = Submission::factory()->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->eic)->get(editorialShowUrl($this, $draft))->assertForbidden();
    });

    it('memberi 404 untuk naskah milik jurnal lain walau EIC punya peran di sana', function () {
        $other = Journal::factory()->create();
        grantRole($this->eic, RoleSlug::Eic, $other);
        $foreign = Submission::factory()->submitted()->create(['journal_id' => $other->id]);

        $this->actingAs($this->eic)->get(editorialShowUrl($this, $foreign))->assertNotFound();
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$other, $foreign]))->assertOk();
    });
});

describe('unduh berkas', function () {
    it('mengizinkan EIC mengunduh naskah utama dan berkas yang tidak terlihat reviewer', function () {
        $manuscript    = editorialFile($this, ['file_name' => 'naskah.pdf']);
        $supplementary = editorialFile($this, ['file_name' => 'data.pdf', 'file_type' => SubmissionFile::TYPE_SUPPLEMENTARY, 'visible_to_reviewer' => false]);

        foreach ([$manuscript, $supplementary] as $file) {
            $this->actingAs($this->eic)
                ->get(route('journal.editorial.submissions.files.download', [$this->journal, $this->submission, $file]))
                ->assertOk()
                ->assertDownload($file->file_name);
        }

        $this->actingAs($this->eic)->get(editorialShowUrl($this))->assertSee('Tidak terlihat reviewer');
    });

    it('menolak berkas di luar tahap submission', function () {
        $file = editorialFile($this, ['file_stage' => 'review']);

        $this->actingAs($this->eic)
            ->get(route('journal.editorial.submissions.files.download', [$this->journal, $this->submission, $file]))
            ->assertNotFound();
    });

    it('memberi 404 untuk berkas milik naskah lain', function () {
        $otherSubmission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id]);
        $file            = editorialFile($this, [], $otherSubmission);

        $this->actingAs($this->eic)
            ->get(route('journal.editorial.submissions.files.download', [$this->journal, $this->submission, $file]))
            ->assertNotFound();
    });

    it('menolak pengguna tanpa hak dan EIC jurnal lain', function (string $case) {
        $file = editorialFile($this);
        $user = match ($case) {
            'author'          => $this->submission->author,
            'admin jurnal'    => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'EIC jurnal lain' => userWithRole(RoleSlug::Eic),
        };

        $this->actingAs($user)
            ->get(route('journal.editorial.submissions.files.download', [$this->journal, $this->submission, $file]))
            ->assertForbidden();
    })->with(['author', 'admin jurnal', 'EIC jurnal lain']);

    it('memberi 404 bila objek hilang dari S3', function () {
        $file = editorialFile($this);
        Storage::disk('s3')->delete($file->storage_path);

        $this->actingAs($this->eic)
            ->get(route('journal.editorial.submissions.files.download', [$this->journal, $this->submission, $file]))
            ->assertNotFound();
    });
});

it('menaut dari antrean Screening ke detail', function () {
    $this->actingAs($this->eic)->get(route('journal.editorial.screening', $this->journal))
        ->assertSee(editorialShowUrl($this), false);
});
