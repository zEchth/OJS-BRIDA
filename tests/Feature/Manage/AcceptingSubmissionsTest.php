<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Section;
use App\Models\Submission;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
});

function settingsPayload(Journal $journal, array $extra = []): array
{
    return $extra + [
        'name'          => $journal->name,
        'contact_email' => 'redaksi@example.test',
    ];
}

it('menerima naskah secara bawaan', function () {
    expect($this->journal->fresh()->accepting_submissions)->toBeTrue()
        ->and($this->journal->acceptsSubmissions())->toBeTrue();
});

it('menutup dan membuka kembali penerimaan naskah lewat Atur Jurnal', function () {
    $url = route('journal.manage.settings.update', $this->journal);

    $this->actingAs($this->admin)->put($url, settingsPayload($this->journal))->assertSessionHasNoErrors();
    expect($this->journal->fresh()->accepting_submissions)->toBeFalse();

    $this->actingAs($this->admin)->put($url, settingsPayload($this->journal, ['accepting_submissions' => '1']))->assertSessionHasNoErrors();
    expect($this->journal->fresh()->accepting_submissions)->toBeTrue();
});

it('menampilkan status penerimaan di beranda publik jurnal', function () {
    $this->get(route('journal.home', $this->journal))->assertSee('Sedang menerima naskah');

    $this->journal->update(['accepting_submissions' => false]);

    $this->get(route('journal.home', $this->journal))->assertSee('Tidak menerima naskah')->assertDontSee('Sedang menerima naskah');
});

it('menyembunyikan jurnal yang menutup penerimaan dari pilihan jurnal Author', function () {
    $this->journal->update(['accepting_submissions' => false]);

    $this->actingAs($this->author)
        ->get(route('wizard.create'))
        ->assertDontSee('<option value="'.$this->journal->id.'"', false);
});

it('hanya Admin Jurnal jurnal itu yang boleh mengubah kotak centang', function () {
    $url      = route('journal.manage.settings.update', $this->journal);
    $outsider = userWithRole(RoleSlug::JournalAdmin, Journal::factory()->create());

    $this->actingAs($this->author)->put($url, settingsPayload($this->journal))->assertForbidden();
    $this->actingAs($outsider)->put($url, settingsPayload($this->journal))->assertForbidden();

    expect($this->journal->fresh()->accepting_submissions)->toBeTrue();
});

it('menampilkan kotak centang pada Atur Jurnal sesuai nilai tersimpan', function () {
    $this->actingAs($this->admin)->get(route('journal.manage.settings.edit', $this->journal))
        ->assertOk()
        ->assertSee('Jurnal sedang menerima naskah')
        ->assertSee('name="accepting_submissions"', false);
});

it('menolak pembuatan draft baru ke jurnal yang menutup penerimaan', function () {
    $section = Section::factory()->for($this->journal)->create();
    $type    = ManuscriptType::factory()->for($this->journal)->create();
    $this->journal->update(['accepting_submissions' => false]);

    $this->actingAs($this->author)
        ->post(route('wizard.store'), [
            'journal_id'         => $this->journal->id,
            'section_id'         => $section->id,
            'manuscript_type_id' => $type->id,
        ])
        ->assertSessionHasErrors('journal_id');

    expect(Submission::count())->toBe(0);
});

it('tidak mengubah naskah yang sudah berjalan ketika penerimaan ditutup', function () {
    $submission = Submission::factory()->for($this->journal)->submitted()->create();

    $this->journal->update(['accepting_submissions' => false]);

    expect($submission->fresh()->status)->toBe($submission->status)
        ->and($submission->fresh()->journal_id)->toBe($this->journal->id);
});

it('menerima draft lagi setelah penerimaan dibuka kembali', function () {
    $section = Section::factory()->for($this->journal)->create();
    $type    = ManuscriptType::factory()->for($this->journal)->create();
    $this->journal->update(['accepting_submissions' => false]);
    $this->journal->update(['accepting_submissions' => true]);

    $this->actingAs($this->author)
        ->post(route('wizard.store'), [
            'journal_id'         => $this->journal->id,
            'section_id'         => $section->id,
            'manuscript_type_id' => $type->id,
        ])
        ->assertSessionHasNoErrors();

    expect(Submission::count())->toBe(1);
});

it('menutup dan membuka kembali penerimaan naskah lewat form jurnal Admin Sistem', function () {
    $systemAdmin = userWithRole(RoleSlug::SystemAdmin);
    $url         = route('admin.journals.update', $this->journal);
    $payload     = settingsPayload($this->journal, ['slug' => $this->journal->slug, 'status' => $this->journal->status]);

    $this->actingAs($systemAdmin)->get(route('admin.journals.show', $this->journal))
        ->assertOk()
        ->assertSee('name="accepting_submissions"', false);

    $this->actingAs($systemAdmin)->put($url, $payload)->assertSessionHasNoErrors();
    expect($this->journal->fresh()->accepting_submissions)->toBeFalse();

    $this->actingAs($systemAdmin)->put($url, $payload + ['accepting_submissions' => '1'])->assertSessionHasNoErrors();
    expect($this->journal->fresh()->accepting_submissions)->toBeTrue();
});
