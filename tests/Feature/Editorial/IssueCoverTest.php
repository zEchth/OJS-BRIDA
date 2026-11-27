<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

/** Edisi dengan sampul yang berkasnya benar-benar ada di disk. */
function issueWithCover(Journal $journal, string $state = 'published'): Issue
{
    $path = UploadedFile::fake()->image('sampul.jpg', 600, 800)->store("journals/{$journal->id}/issues/cover", 's3');

    return Issue::factory()->{$state}()->create(['journal_id' => $journal->id, 'cover_image' => $path]);
}

describe('unggah dan hapus', function () {
    it('menyimpan sampul edisi, juga setelah edisi terbit, dan menghapus sampul lama', function (string $state) {
        $issue = Issue::factory()->{$state}()->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->eic)
            ->post(route('journal.editorial.issues.cover.update', [$this->journal, $issue]), ['cover' => UploadedFile::fake()->image('a.jpg', 600, 800)])
            ->assertRedirect(route('journal.editorial.issues.show', [$this->journal, $issue]))
            ->assertSessionHasNoErrors();

        $first = $issue->fresh()->cover_image;
        expect($first)->toStartWith("journals/{$this->journal->id}/issues/{$issue->id}/cover/");
        Storage::disk('s3')->assertExists($first);

        $this->actingAs($this->eic)
            ->post(route('journal.editorial.issues.cover.update', [$this->journal, $issue]), ['cover' => UploadedFile::fake()->image('b.png', 600, 800)])
            ->assertSessionHasNoErrors();

        $second = $issue->fresh()->cover_image;
        expect($second)->not->toBe($first)
            ->and($issue->fresh()->status)->toBe($issue->status);
        Storage::disk('s3')->assertMissing($first);
        Storage::disk('s3')->assertExists($second);
    })->with(['draft', 'scheduled', 'published']);

    it('menolak berkas yang tidak memenuhi ketentuan', function (?UploadedFile $file) {
        $issue = Issue::factory()->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->eic)
            ->post(route('journal.editorial.issues.cover.update', [$this->journal, $issue]), ['cover' => $file])
            ->assertSessionHasErrors('cover');

        expect($issue->fresh()->cover_image)->toBeNull();
    })->with([
        'kosong'          => [null],
        'pdf'             => fn () => UploadedFile::fake()->create('a.pdf', 10),
        'gif'             => fn () => UploadedFile::fake()->image('a.gif', 600, 800),
        'lebih dari 5 MB' => fn () => UploadedFile::fake()->image('a.jpg', 600, 800)->size(5121),
        'terlalu kecil'   => fn () => UploadedFile::fake()->image('a.jpg', 200, 300),
    ]);

    it('menghapus berkas dan mengosongkan kolom sampul', function () {
        $issue = issueWithCover($this->journal);
        $path  = $issue->cover_image;

        $this->actingAs($this->eic)
            ->delete(route('journal.editorial.issues.cover.destroy', [$this->journal, $issue]))
            ->assertRedirect(route('journal.editorial.issues.show', [$this->journal, $issue]));

        expect($issue->fresh()->cover_image)->toBeNull();
        Storage::disk('s3')->assertMissing($path);
    });
});

describe('otorisasi', function () {
    it('menolak peran selain EIC jurnal itu', function (RoleSlug $role, bool $sameJournal) {
        $issue = issueWithCover($this->journal);
        $user  = userWithRole($role, $sameJournal ? $this->journal : Journal::factory()->create());

        $this->actingAs($user)
            ->post(route('journal.editorial.issues.cover.update', [$this->journal, $issue]), ['cover' => UploadedFile::fake()->image('a.jpg', 600, 800)])
            ->assertForbidden();
        $this->actingAs($user)
            ->delete(route('journal.editorial.issues.cover.destroy', [$this->journal, $issue]))
            ->assertForbidden();

        expect($issue->fresh()->cover_image)->toBe($issue->cover_image);
        Storage::disk('s3')->assertExists($issue->cover_image);
    })->with([
        'Admin Jurnal'    => [RoleSlug::JournalAdmin, true],
        'Section Editor'  => [RoleSlug::SectionEditor, true],
        'Author'          => [RoleSlug::Author, true],
        'EIC jurnal lain' => [RoleSlug::Eic, false],
    ]);

    it('mengunci sampul edisi yang diarsipkan', function () {
        $issue = issueWithCover($this->journal, 'archived');

        $this->actingAs($this->eic)
            ->post(route('journal.editorial.issues.cover.update', [$this->journal, $issue]), ['cover' => UploadedFile::fake()->image('a.jpg', 600, 800)])
            ->assertForbidden();
        $this->actingAs($this->eic)
            ->delete(route('journal.editorial.issues.cover.destroy', [$this->journal, $issue]))
            ->assertForbidden();

        expect($issue->fresh()->cover_image)->toBe($issue->cover_image);
    });

    it('menjawab 404 untuk edisi jurnal lain di alamat jurnal ini', function () {
        $foreign = issueWithCover(Journal::factory()->create());

        $this->actingAs($this->eic)
            ->delete(route('journal.editorial.issues.cover.destroy', [$this->journal, $foreign]))
            ->assertNotFound();
        $this->get(route('journal.issue.cover', [$this->journal, $foreign]))->assertNotFound();
    });

    it('menampilkan panel sampul di halaman susunan edisi kecuali untuk edisi arsip', function () {
        $published = Issue::factory()->published()->create(['journal_id' => $this->journal->id]);
        $archived  = Issue::factory()->archived()->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->eic)->get(route('journal.editorial.issues.show', [$this->journal, $published]))
            ->assertOk()->assertSee('Unggah sampul edisi');
        $this->actingAs($this->eic)->get(route('journal.editorial.issues.show', [$this->journal, $archived]))
            ->assertOk()->assertDontSee('Unggah sampul edisi');
    });
});

describe('penyajian berkas', function () {
    it('men-stream sampul edisi terbit ke publik dengan header cache dan ETag', function () {
        $issue = issueWithCover($this->journal);

        $response = $this->get(route('journal.issue.cover', [$this->journal, $issue]))->assertOk();

        expect($response->headers->get('Cache-Control'))->toContain('public')
            ->and($response->headers->get('ETag'))->not->toBeNull();

        $this->get(route('journal.issue.cover', [$this->journal, $issue]), ['If-None-Match' => $response->headers->get('ETag')])
            ->assertStatus(304);
    });

    it('menyembunyikan sampul edisi yang belum terbit dari publik, tetapi menampilkannya ke EIC', function (string $state) {
        $issue = issueWithCover($this->journal, $state);

        $this->get(route('journal.issue.cover', [$this->journal, $issue]))->assertNotFound();
        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))
            ->get(route('journal.issue.cover', [$this->journal, $issue]))->assertNotFound();

        $response = $this->actingAs($this->eic)->get(route('journal.issue.cover', [$this->journal, $issue]))->assertOk();

        expect($response->headers->get('Cache-Control'))->toContain('no-store')->not->toContain('public');
    })->with(['draft', 'scheduled', 'archived']);

    it('menjawab 404 bila edisi belum punya sampul', function () {
        $issue = Issue::factory()->published()->create(['journal_id' => $this->journal->id]);

        $this->get(route('journal.issue.cover', [$this->journal, $issue]))->assertNotFound();
    });
});

describe('tampilan publik', function () {
    beforeEach(function () {
        $this->journal->update(['cover_image' => "journals/{$this->journal->id}/cover/jurnal.jpg"]);
    });

    /** Halaman publik yang menampilkan sampul sebuah edisi, termasuk detail artikelnya. */
    function issueCoverPages(Journal $journal, Issue $issue): array
    {
        $article = Submission::factory()->create(['journal_id' => $journal->id, 'status' => SubmissionStatus::Published, 'published_at' => now()]);
        IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $article->id]);

        return [
            route('journal.home', $journal),
            route('journal.archive', $journal),
            route('journal.issue', [$journal, $issue]),
            route('journal.article', [$journal, $article->id]),
        ];
    }

    it('memakai sampul edisi bila ada', function () {
        $issue = issueWithCover($this->journal);

        foreach (issueCoverPages($this->journal, $issue) as $url) {
            $this->get($url)->assertOk()->assertSee($issue->coverUrl($this->journal), false);
        }
    });

    it('memakai sampul jurnal bila edisi belum punya sampul', function () {
        $issue = Issue::factory()->published()->create(['journal_id' => $this->journal->id]);

        foreach (issueCoverPages($this->journal, $issue) as $url) {
            $this->get($url)->assertOk()
                ->assertSee($this->journal->coverUrl(), false)
                ->assertDontSee(route('journal.issue.cover', [$this->journal, $issue]), false);
        }
    });
});
