<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Section;
use App\Models\Submission;
use App\Models\User;

beforeEach(function () {
    $this->journal = Journal::factory()->create(['name' => 'Jurnal Alfa']);
    $this->section = Section::factory()->for($this->journal)->create();
    $this->type    = ManuscriptType::factory()->for($this->journal)->create();
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
});

function startPayload(Journal $journal, ?Section $section = null, ?ManuscriptType $type = null): array
{
    return [
        'journal_id'         => $journal->id,
        'section_id'         => ($section ?? Section::factory()->for($journal)->create())->id,
        'manuscript_type_id' => ($type ?? ManuscriptType::factory()->for($journal)->create())->id,
    ];
}

describe('daftar jurnal', function () {
    it('hanya menampilkan jurnal aktif tempat pengguna Author aktif', function () {
        // Diperiksa pada pilihan jurnal di form; sidebar boleh menampilkan semua penugasan peran
        $radio = fn (Journal $journal) => '<option value="'.$journal->id.'"';

        $pending  = Journal::factory()->pending()->create();
        $archived = Journal::factory()->archived()->create();
        $noRole   = Journal::factory()->create();
        $waiting  = Journal::factory()->create();
        grantRole($this->author, RoleSlug::Author, $pending);
        grantRole($this->author, RoleSlug::Author, $archived);
        grantRole($this->author, RoleSlug::Author, $waiting, 'pending');
        grantRole($this->author, RoleSlug::Reviewer, $noRole);

        $this->actingAs($this->author)
            ->get(route('wizard.create'))
            ->assertOk()
            ->assertSee($radio($this->journal), false)
            ->assertDontSee($radio($pending), false)
            ->assertDontSee($radio($archived), false)
            ->assertDontSee($radio($noRole), false)
            ->assertDontSee($radio($waiting), false);
    });

    it('menampilkan seksi dan jenis naskah aktif saja', function () {
        Section::factory()->for($this->journal)->create(['name' => 'Seksi Nonaktif', 'is_active' => false]);
        ManuscriptType::factory()->for($this->journal)->create(['name' => 'Jenis Nonaktif', 'is_active' => false]);

        $this->actingAs($this->author)
            ->get(route('wizard.create'))
            ->assertSee($this->section->name)
            ->assertSee($this->type->name)
            ->assertDontSee('Seksi Nonaktif')
            ->assertDontSee('Jenis Nonaktif');
    });

    it('menampilkan pesan dan tautan pendaftaran peran bila belum punya peran Author aktif', function () {
        $reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

        $this->actingAs($reviewer)
            ->get(route('wizard.create'))
            ->assertOk()
            ->assertSee('Anda belum bisa mengirim naskah')
            ->assertSee(route('settings.roles'), false);
    });

    it('mengarahkan tamu ke login dan mengeluarkan akun nonaktif', function () {
        $this->get(route('wizard.create'))->assertRedirect(route('login'));

        $inactive = User::factory()->inactive()->create();
        grantRole($inactive, RoleSlug::Author, $this->journal);

        $this->actingAs($inactive)->get(route('wizard.create'))->assertRedirect(route('login'));
    });
});

describe('membuat draft', function () {
    it('membuat draft milik pengguna dengan judul kosong lalu lanjut ke langkah Persyaratan', function () {
        $response = $this->actingAs($this->author)
            ->post(route('wizard.store'), startPayload($this->journal, $this->section, $this->type));

        $submission = Submission::sole();

        $response->assertRedirect(route('wizard.requirements', $submission));

        expect($submission->author_id)->toBe($this->author->id)
            ->and($submission->journal_id)->toBe($this->journal->id)
            ->and($submission->section_id)->toBe($this->section->id)
            ->and($submission->manuscript_type_id)->toBe($this->type->id)
            ->and($submission->isDraft())->toBeTrue()
            ->and($submission->title)->toBe('')
            ->and($submission->display_title)->toBe('(Draft tanpa judul)');
    });

    it('tidak membuat draft hanya karena halaman dibuka', function () {
        $this->actingAs($this->author)->get(route('wizard.create'))->assertOk();

        expect(Submission::count())->toBe(0);
    });

    it('menolak jurnal yang tidak boleh dipilih tanpa membuat draft', function (string $case) {
        $target = match ($case) {
            'jurnal pending'        => Journal::factory()->pending()->create(),
            'jurnal diarsipkan'     => Journal::factory()->archived()->create(),
            'tanpa peran Author'    => Journal::factory()->create(),
            'peran Author pending'  => tap(Journal::factory()->create(), fn ($j) => grantRole($this->author, RoleSlug::Author, $j, 'pending')),
            'peran Author nonaktif' => tap(Journal::factory()->create(), fn ($j) => grantRole($this->author, RoleSlug::Author, $j, 'inactive')),
        };

        if (str_starts_with($case, 'jurnal')) {
            grantRole($this->author, RoleSlug::Author, $target);
        }

        $this->actingAs($this->author)
            ->post(route('wizard.store'), startPayload($target))
            ->assertSessionHasErrors('journal_id');

        expect(Submission::count())->toBe(0);
    })->with(['jurnal pending', 'jurnal diarsipkan', 'tanpa peran Author', 'peran Author pending', 'peran Author nonaktif']);

    it('menolak seksi atau jenis naskah dari jurnal lain', function () {
        $other = Journal::factory()->create();

        $this->actingAs($this->author)
            ->post(route('wizard.store'), [
                'journal_id'         => $this->journal->id,
                'section_id'         => Section::factory()->for($other)->create()->id,
                'manuscript_type_id' => ManuscriptType::factory()->for($other)->create()->id,
            ])
            ->assertSessionHasErrors(['section_id', 'manuscript_type_id']);

        expect(Submission::count())->toBe(0);
    });

    it('menolak seksi atau jenis naskah yang nonaktif', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.store'), [
                'journal_id'         => $this->journal->id,
                'section_id'         => Section::factory()->for($this->journal)->create(['is_active' => false])->id,
                'manuscript_type_id' => ManuscriptType::factory()->for($this->journal)->create(['is_active' => false])->id,
            ])
            ->assertSessionHasErrors(['section_id', 'manuscript_type_id']);
    });

    it('mewajibkan jurnal, seksi, dan jenis naskah', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.store'), [])
            ->assertSessionHasErrors(['journal_id', 'section_id', 'manuscript_type_id']);
    });

    it('mengizinkan banyak draft untuk pengguna yang sama', function () {
        $this->actingAs($this->author)->post(route('wizard.store'), startPayload($this->journal));
        $this->actingAs($this->author)->post(route('wizard.store'), startPayload($this->journal));

        expect(Submission::count())->toBe(2);
    });
});

describe('mengubah draft', function () {
    beforeEach(function () {
        $this->draft = Submission::factory()->create([
            'journal_id'         => $this->journal->id,
            'section_id'         => $this->section->id,
            'manuscript_type_id' => $this->type->id,
            'author_id'          => $this->author->id,
        ]);
    });

    it('mengubah seksi dan jenis naskah', function () {
        $section = Section::factory()->for($this->journal)->create();
        $type    = ManuscriptType::factory()->for($this->journal)->create();

        $this->actingAs($this->author)
            ->put(route('wizard.update', $this->draft), ['section_id' => $section->id, 'manuscript_type_id' => $type->id])
            ->assertRedirect(route('wizard.requirements', $this->draft));

        expect($this->draft->fresh()->section_id)->toBe($section->id)
            ->and($this->draft->fresh()->manuscript_type_id)->toBe($type->id);
    });

    it('mengunci jurnal: permintaan mengganti jurnal diabaikan', function () {
        $other = Journal::factory()->create();
        grantRole($this->author, RoleSlug::Author, $other);

        $this->actingAs($this->author)
            ->put(route('wizard.update', $this->draft), [
                'journal_id'         => $other->id,
                'section_id'         => $this->section->id,
                'manuscript_type_id' => $this->type->id,
            ])
            ->assertSessionHasNoErrors();

        expect($this->draft->fresh()->journal_id)->toBe($this->journal->id);
    });

    it('menolak seksi atau jenis naskah jurnal lain', function () {
        $other = Journal::factory()->create();

        $this->actingAs($this->author)
            ->put(route('wizard.update', $this->draft), [
                'section_id'         => Section::factory()->for($other)->create()->id,
                'manuscript_type_id' => ManuscriptType::factory()->for($other)->create()->id,
            ])
            ->assertSessionHasErrors(['section_id', 'manuscript_type_id']);

        expect($this->draft->fresh()->section_id)->toBe($this->section->id);
    });

    it('menampilkan form ubah dengan jurnal terkunci', function () {
        $this->actingAs($this->author)
            ->get(route('wizard.edit', $this->draft))
            ->assertOk()
            ->assertSee('Jurnal tidak dapat diganti');
    });

    it('menolak pemilik mengubah naskah yang sudah dikirim', function () {
        $submitted = Submission::factory()->submitted()->create(['author_id' => $this->author->id]);

        $this->actingAs($this->author)->get(route('wizard.edit', $submitted))->assertForbidden();
        $this->actingAs($this->author)
            ->put(route('wizard.update', $submitted), startPayload($submitted->journal))
            ->assertForbidden();
    });

    it('menjawab 403 (bukan pesan validasi) untuk pengguna lain walau datanya kosong', function () {
        $stranger = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($stranger)->put(route('wizard.update', $this->draft), [])->assertForbidden();
        $this->actingAs($this->author)
            ->put(route('wizard.update', Submission::factory()->submitted()->create(['author_id' => $this->author->id])), [])
            ->assertForbidden();
    });

    it('menolak pengguna lain membuka atau mengubah draft', function () {
        $stranger = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($stranger)->get(route('wizard.edit', $this->draft))->assertForbidden();
        $this->actingAs($stranger)->get(route('wizard.requirements', $this->draft))->assertForbidden();
        $this->actingAs($stranger)
            ->put(route('wizard.update', $this->draft), ['section_id' => $this->section->id, 'manuscript_type_id' => $this->type->id])
            ->assertForbidden();
    });
});

it('mengaktifkan menu Kirim Naskah di sidebar Author', function () {
    $this->actingAs($this->author)
        ->get(route('submissions.index'))
        ->assertSee(route('wizard.create'), false);
});

describe('batas draft terbuka (temuan audit F06)', function () {
    it('menolak draft baru bila author sudah punya draft terbuka sebanyak batasnya, tetapi naskah terkirim tidak dihitung', function () {
        config(['drafts.max_open_per_user' => 2]);
        Submission::factory()->count(2)->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);
        Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);

        $this->actingAs($this->author)
            ->post(route('wizard.store'), startPayload($this->journal, $this->section, $this->type))
            ->assertSessionHasErrors(['journal_id' => 'Anda sudah punya 2 draft yang belum dikirim. Selesaikan atau hapus salah satunya sebelum membuat draft baru.']);

        expect(Submission::where('author_id', $this->author->id)->count())->toBe(3);
    });

    it('membatasi laju pembuatan draft per akun', function () {
        config(['drafts.max_open_per_user' => 100]);

        foreach (range(1, 20) as $attempt) {
            $this->actingAs($this->author)->post(route('wizard.store'), startPayload($this->journal, $this->section, $this->type));
        }

        $this->actingAs($this->author)
            ->post(route('wizard.store'), startPayload($this->journal, $this->section, $this->type))
            ->assertTooManyRequests();
    });
});
