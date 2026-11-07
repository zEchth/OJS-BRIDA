<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
});

function assignedSubmission(object $test, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create($attributes + [
        'journal_id'        => $test->journal->id,
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'editor_assignment',
        'section_editor_id' => $test->editor->id,
    ]);
}

function assignedFile(Submission $submission, array $attributes = []): SubmissionFile
{
    $file = SubmissionFile::factory()->create($attributes + ['submission_id' => $submission->id, 'storage_path' => "journals/{$submission->journal_id}/submissions/{$submission->id}/".str()->uuid().'.pdf']);
    Storage::disk('s3')->put($file->storage_path, 'isi berkas');

    return $file;
}

describe('Naskah Saya', function () {
    it('hanya menampilkan naskah yang ditugaskan kepada Section Editor di jurnal URL', function () {
        $mine    = assignedSubmission($this, ['title' => 'Naskah Ditugaskan Padaku']);
        $others  = assignedSubmission($this, ['title' => 'Naskah Editor Lain', 'section_editor_id' => userWithRole(RoleSlug::SectionEditor, $this->journal)->id]);
        $waiting = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'title' => 'Naskah Belum Ditugaskan']);
        $foreign = Submission::factory()->submitted()->create(['journal_id' => Journal::factory()->create()->id, 'title' => 'Naskah Jurnal Lain', 'section_editor_id' => $this->editor->id]);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))
            ->assertOk()
            ->assertSee('Naskah Ditugaskan Padaku')
            ->assertDontSee('Naskah Editor Lain')
            ->assertDontSee('Naskah Belum Ditugaskan')
            ->assertDontSee('Naskah Jurnal Lain');
    });

    it('mencari berdasarkan judul dan ID, serta menampilkan keadaan kosong', function () {
        $mine = assignedSubmission($this, ['title' => 'Irigasi Pintar']);
        assignedSubmission($this, ['title' => 'Tanaman Obat']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', [$this->journal, 'q' => 'Irigasi']))
            ->assertSee('Irigasi Pintar')->assertDontSee('Tanaman Obat');
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', [$this->journal, 'q' => 'BR-'.$mine->id]))
            ->assertSee('Irigasi Pintar')->assertDontSee('Tanaman Obat');

        $empty = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $this->actingAs($empty)->get(route('journal.editorial.assigned.index', $this->journal))
            ->assertSee('Belum ada naskah yang ditugaskan');
    });

    it('menyembunyikan naskah yang ditulis Section Editor sendiri', function () {
        assignedSubmission($this, ['title' => 'Naskah Tulisanku Sendiri', 'author_id' => $this->editor->id]);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))
            ->assertDontSee('Naskah Tulisanku Sendiri');
    });

    it('menolak peran selain Section Editor', function (string $case) {
        $user = match ($case) {
            'author'       => userWithRole(RoleSlug::Author, $this->journal),
            'admin jurnal' => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'eic'          => userWithRole(RoleSlug::Eic, $this->journal),
            'SE nonaktif'  => userWithRole(RoleSlug::SectionEditor, $this->journal, 'inactive'),
        };

        $this->actingAs($user)->get(route('journal.editorial.assigned.index', $this->journal))->assertForbidden();
    })->with(['author', 'admin jurnal', 'eic', 'SE nonaktif']);

    it('mengalihkan tamu ke login', function () {
        $this->get(route('journal.editorial.assigned.index', $this->journal))->assertRedirect(route('login'));
    });
});

describe('detail naskah', function () {
    it('menampilkan detail lengkap termasuk co-author dan riwayat', function () {
        $submission = assignedSubmission($this, ['title' => 'Irigasi Pintar Berbasis IoT', 'abstract' => 'Abstrak untuk SE.']);
        SubmissionAuthor::factory()->create(['submission_id' => $submission->id, 'author_name' => 'Dr. Co Author']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $submission]))
            ->assertOk()
            ->assertSee('Irigasi Pintar Berbasis IoT')
            ->assertSee('Abstrak untuk SE.')
            ->assertSee('Dr. Co Author')
            ->assertDontSee('Keputusan screening');
    });

    it('menolak SE lain, SE nonaktif, penulis sendiri, draft, dan peran lain', function (string $case) {
        $submission = assignedSubmission($this);

        $user = match ($case) {
            'SE lain'      => userWithRole(RoleSlug::SectionEditor, $this->journal),
            'EIC'          => userWithRole(RoleSlug::Eic, $this->journal),
            'author'       => $submission->author,
            'admin jurnal' => userWithRole(RoleSlug::JournalAdmin, $this->journal),
            'admin sistem' => userWithRole(RoleSlug::SystemAdmin),
        };

        $this->actingAs($user)->get(route('journal.editorial.assigned.show', [$this->journal, $submission]))->assertForbidden();
    })->with(['SE lain', 'EIC', 'author', 'admin jurnal', 'admin sistem']);

    it('menolak SE yang peran aktifnya dinonaktifkan', function () {
        $submission = assignedSubmission($this);
        $this->editor->journalRoles()->update(['status' => 'inactive']);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $submission]))->assertForbidden();
    });

    it('menolak SE yang adalah penulis naskah itu, pengirim maupun co-author', function () {
        $own = assignedSubmission($this, ['author_id' => $this->editor->id]);
        $co  = assignedSubmission($this);
        SubmissionAuthor::factory()->create(['submission_id' => $co->id, 'user_id' => $this->editor->id]);

        foreach ([$own, $co] as $submission) {
            $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $submission]))->assertForbidden();
        }
    });

    it('menolak draft', function () {
        $draft = Submission::factory()->create(['journal_id' => $this->journal->id, 'section_editor_id' => $this->editor->id]);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $draft]))->assertForbidden();
    });

    it('memberi 404 untuk naskah jurnal lain walau SE punya peran di sana', function () {
        $other = Journal::factory()->create();
        grantRole($this->editor, RoleSlug::SectionEditor, $other);
        $foreign = Submission::factory()->submitted()->create(['journal_id' => $other->id, 'section_editor_id' => $this->editor->id]);

        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$this->journal, $foreign]))->assertNotFound();
        $this->actingAs($this->editor)->get(route('journal.editorial.assigned.show', [$other, $foreign]))->assertOk();
    });
});

describe('unduh berkas', function () {
    it('mengizinkan SE yang ditugaskan mengunduh semua berkas tahap submission', function () {
        $submission    = assignedSubmission($this);
        $manuscript    = assignedFile($submission, ['file_name' => 'naskah.pdf']);
        $supplementary = assignedFile($submission, ['file_name' => 'data.pdf', 'file_type' => SubmissionFile::TYPE_SUPPLEMENTARY, 'visible_to_reviewer' => false]);

        foreach ([$manuscript, $supplementary] as $file) {
            $this->actingAs($this->editor)
                ->get(route('journal.editorial.assigned.files.download', [$this->journal, $submission, $file]))
                ->assertOk()
                ->assertDownload($file->file_name);
        }
    });

    it('menolak SE lain, berkas di luar tahap submission, dan berkas naskah lain', function () {
        $submission = assignedSubmission($this);
        $file       = assignedFile($submission);
        $reviewFile = assignedFile($submission, ['file_stage' => 'review']);
        $otherFile  = assignedFile(assignedSubmission($this));

        $this->actingAs(userWithRole(RoleSlug::SectionEditor, $this->journal))
            ->get(route('journal.editorial.assigned.files.download', [$this->journal, $submission, $file]))->assertForbidden();
        $this->actingAs($this->editor)
            ->get(route('journal.editorial.assigned.files.download', [$this->journal, $submission, $reviewFile]))->assertNotFound();
        $this->actingAs($this->editor)
            ->get(route('journal.editorial.assigned.files.download', [$this->journal, $submission, $otherFile]))->assertNotFound();
    });
});

it('mengaktifkan menu Naskah Saya di sidebar Section Editor', function () {
    $this->actingAs($this->editor)->get(route('journal.editorial.assigned.index', $this->journal))
        ->assertSee(route('journal.editorial.assigned.index', $this->journal), false);
});
