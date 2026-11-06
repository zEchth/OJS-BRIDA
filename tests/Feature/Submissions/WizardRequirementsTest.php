<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Models\ManuscriptType;
use App\Models\Submission;
use App\Models\SubmissionRequirement;

function addRequirement(Journal $journal, string $content, bool $required = true, bool $active = true): SubmissionRequirement
{
    return SubmissionRequirement::create([
        'journal_id'  => $journal->id,
        'content'     => $content,
        'is_required' => $required,
        'is_active'   => $active,
        'sort_order'  => (int) SubmissionRequirement::where('journal_id', $journal->id)->max('sort_order') + 1,
    ]);
}

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
    $this->draft   = Submission::factory()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);

    $this->wajib    = addRequirement($this->journal, 'Naskah orisinal');
    $this->opsional = addRequirement($this->journal, 'URL referensi dicantumkan', required: false);
    $this->nonaktif = addRequirement($this->journal, 'Butir lama', active: false);
});

describe('tampilan', function () {
    it('menampilkan butir aktif dengan sifatnya dan menyembunyikan yang nonaktif', function () {
        $this->actingAs($this->author)
            ->get(route('wizard.requirements', $this->draft))
            ->assertOk()
            ->assertSeeInOrder(['Naskah orisinal', 'Wajib', 'URL referensi dicantumkan', 'Opsional'])
            ->assertDontSee('Butir lama');
    });

    it('menampilkan template aktif untuk jenis naskah ini atau semua jenis, tanpa yang lain', function () {
        $type = ManuscriptType::factory()->for($this->journal)->create();
        $this->draft->update(['manuscript_type_id' => $type->id]);

        JournalTemplate::factory()->for($this->journal)->create(['label' => 'Template Semua Jenis', 'manuscript_type_id' => null]);
        JournalTemplate::factory()->for($this->journal)->create(['label' => 'Template Jenis Ini', 'manuscript_type_id' => $type->id]);
        JournalTemplate::factory()->for($this->journal)->create(['label' => 'Template Jenis Lain', 'manuscript_type_id' => ManuscriptType::factory()->for($this->journal)->create()->id]);
        JournalTemplate::factory()->for($this->journal)->inactive()->create(['label' => 'Template Nonaktif']);

        $this->actingAs($this->author)
            ->get(route('wizard.requirements', $this->draft))
            ->assertSee('Template Semua Jenis')
            ->assertSee('Template Jenis Ini')
            ->assertDontSee('Template Jenis Lain')
            ->assertDontSee('Template Nonaktif');
    });

    it('mencentang kembali butir yang sudah disetujui saat langkah dibuka lagi', function () {
        $this->actingAs($this->author)->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]]);

        $this->actingAs($this->author)
            ->get(route('wizard.requirements', $this->draft))
            ->assertViewHas('agreedContents', ['Naskah orisinal']);
    });
});

describe('menyetujui persyaratan', function () {
    it('menolak bila butir wajib belum dicentang dan tidak menyimpan apa pun', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->opsional->id]])
            ->assertSessionHasErrors('agreed');

        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), [])
            ->assertSessionHasErrors('agreed');

        $draft = $this->draft->fresh();
        expect($draft->requirements_agreed_at)->toBeNull()
            ->and($draft->requirements_snapshot)->toBeNull();
    });

    it('menerima bila semua butir wajib dicentang walau yang opsional dilewati', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]])
            ->assertRedirect(route('wizard.upload', $this->draft));

        expect($this->draft->fresh()->requirements_agreed_at)->not->toBeNull();
    });

    it('hanya menyalin butir yang dicentang; butir opsional yang dilewati tidak tercatat', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]]);

        expect($this->draft->fresh()->requirements_snapshot)->toBe([
            ['content' => 'Naskah orisinal', 'is_required' => true],
        ]);
    });

    it('menyalin butir yang dicentang bersama waktu persetujuan', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id, $this->opsional->id]]);

        $draft = $this->draft->fresh();

        expect($draft->requirements_snapshot)->toBe([
            ['content' => 'Naskah orisinal', 'is_required' => true],
            ['content' => 'URL referensi dicantumkan', 'is_required' => false],
        ])->and($draft->requirements_agreed_at)->not->toBeNull();
    });

    it('tidak mengubah snapshot saat persyaratan jurnal diedit sesudahnya', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]]);

        $this->wajib->update(['content' => 'Teks sudah diubah admin']);
        addRequirement($this->journal, 'Butir baru');

        expect($this->draft->fresh()->requirements_snapshot)->toBe([
            ['content' => 'Naskah orisinal', 'is_required' => true],
        ]);
    });

    it('membuat snapshot baru bila disimpan ulang pada draft yang sama', function () {
        $this->actingAs($this->author)->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]]);
        $this->wajib->update(['content' => 'Teks diperbarui']);
        $this->actingAs($this->author)->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]]);

        expect($this->draft->fresh()->requirements_snapshot[0]['content'])->toBe('Teks diperbarui');
    });

    it('menghitung butir wajib dari data server, bukan dari yang dikirim browser', function () {
        $baru = addRequirement($this->journal, 'Butir wajib baru');

        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]])
            ->assertSessionHasErrors('agreed');

        expect($baru->exists)->toBeTrue();
    });

    it('mengizinkan lanjut bila jurnal tidak punya persyaratan', function () {
        SubmissionRequirement::query()->delete();

        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), [])
            ->assertRedirect(route('wizard.upload', $this->draft));

        expect($this->draft->fresh()->requirements_snapshot)->toBe([])
            ->and($this->draft->fresh()->requirements_agreed_at)->not->toBeNull();
    });
});

describe('urutan langkah', function () {
    it('mengarahkan langkah Unggah kembali ke Persyaratan sebelum persyaratan disetujui', function () {
        $this->actingAs($this->author)
            ->get(route('wizard.upload', $this->draft))
            ->assertRedirect(route('wizard.requirements', $this->draft));
    });

    it('membuka langkah Unggah setelah persyaratan disetujui', function () {
        $this->actingAs($this->author)->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]]);

        $this->actingAs($this->author)->get(route('wizard.upload', $this->draft))->assertOk();
    });
});

describe('otorisasi', function () {
    it('menjawab 403 bagi pengguna lain dan naskah yang sudah dikirim', function () {
        $stranger  = userWithRole(RoleSlug::Author, $this->journal);
        $submitted = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);

        $this->actingAs($stranger)->get(route('wizard.requirements', $this->draft))->assertForbidden();
        $this->actingAs($stranger)->post(route('wizard.requirements.agree', $this->draft), ['agreed' => [$this->wajib->id]])->assertForbidden();
        $this->actingAs($this->author)->get(route('wizard.requirements', $submitted))->assertForbidden();
        $this->actingAs($this->author)->post(route('wizard.requirements.agree', $submitted), [])->assertForbidden();

        expect($this->draft->fresh()->requirements_agreed_at)->toBeNull();
    });
});
