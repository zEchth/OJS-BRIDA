<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;

/*
 * Temuan audit F05: email co-author yang diketik author tidak boleh mengecualikan staf dari naskah.
 * Klaim itu hanya menjadi tanda peringatan bagi editor.
 */

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->section = Section::factory()->for($this->journal)->create();
    $this->editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->section->editors()->attach($this->editor->id);

    $this->submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'section_id' => $this->section->id]);
    $this->submission->contributors()->create([
        'author_name' => 'Nama Diklaim', 'email' => strtoupper($this->eic->email), 'user_id' => null, 'author_order' => 2, 'is_corresponding' => false,
    ]);
});

it('membiarkan EIC yang emailnya dicantumkan author tetap memutuskan screening, dengan peringatan', function () {
    expect($this->eic->can('screen', $this->submission))->toBeTrue();

    $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
        ->assertOk()
        ->assertSee('Email Anda tercantum sebagai co-author naskah ini')
        ->assertDontSee('Anda adalah penulis naskah ini');

    $this->actingAs($this->eic)
        ->post(route('journal.editorial.submissions.send-to-review', [$this->journal, $this->submission]), ['section_editor_id' => $this->editor->id, 'confirm_anonymized' => '1'])
        ->assertSessionHasNoErrors();

    expect($this->submission->fresh()->status)->toBe(SubmissionStatus::InReview);
});

it('menandai calon Section Editor yang emailnya dicantumkan sebagai co-author', function () {
    $this->submission->contributors()->create([
        'author_name' => 'Klaim Kedua', 'email' => $this->editor->email, 'user_id' => null, 'author_order' => 3, 'is_corresponding' => false,
    ]);

    $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $this->submission]))
        ->assertSee($this->editor->name.' · tercantum sebagai co-author');
});

it('melepas tautan akun co-author lama lewat migration, tanpa mengubah baris pengirim', function () {
    $this->submission->ensureSubmitterContributor();
    $linked = $this->submission->contributors()->create([
        'author_name' => 'Tertaut Lama', 'email' => $this->editor->email, 'user_id' => $this->editor->id, 'author_order' => 4, 'is_corresponding' => false,
    ]);

    (require database_path('migrations/2026_11_25_072227_unlink_unverified_coauthor_accounts.php'))->up();

    expect($linked->fresh()->user_id)->toBeNull()
        ->and(SubmissionAuthor::where('submission_id', $this->submission->id)->where('user_id', $this->submission->author_id)->exists())->toBeTrue()
        ->and($this->submission->fresh()->isWrittenBy($this->editor))->toBeFalse();
});
