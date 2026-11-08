<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\PublicationFlowStep;
use App\Services\JournalProvisioner;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);

    $this->steps = fn (int $count, array $override = []) => collect(range(1, $count))
        ->map(fn ($n) => array_merge(['title' => "Langkah {$n}", 'description' => "Deskripsi {$n}", 'icon' => 'send', 'color' => 'gold'], $override))
        ->all();

    $this->save = fn (array $steps, array $extra = []) => $this->actingAs($this->admin)
        ->put(route('journal.manage.flow.update', $this->journal), $extra + ['steps' => $steps, 'show_publication_flow' => 1]);
});

describe('kelola', function () {
    it('mengisi alur bawaan empat langkah saat pertama dibuka', function () {
        $this->actingAs($this->admin)->get(route('journal.manage.flow.edit', $this->journal))
            ->assertOk()->assertSee('Pengajuan')->assertSee('Publikasi');

        expect($this->journal->publicationFlowSteps()->pluck('title')->all())->toBe(['Pengajuan', 'Review', 'Revisi', 'Publikasi']);
    });

    it('menyimpan langkah baru dengan urutan sesuai kiriman dan menggantikan yang lama', function () {
        ($this->save)([
            ['title' => 'Kedua', 'description' => null, 'icon' => 'users', 'color' => 'ok'],
            ['title' => 'Pertama', 'description' => 'x', 'icon' => 'send', 'color' => 'navy'],
        ])->assertSessionHasNoErrors();

        $saved = $this->journal->publicationFlowSteps()->get();

        expect($saved->pluck('title')->all())->toBe(['Kedua', 'Pertama'])
            ->and($saved->pluck('sort_order')->all())->toBe([1, 2])
            ->and($saved->first()->icon)->toBe('users');
    });

    it('menegakkan batas 1 sampai 8 langkah', function () {
        ($this->save)(($this->steps)(1))->assertSessionHasNoErrors();
        ($this->save)(($this->steps)(8))->assertSessionHasNoErrors();
        ($this->save)(($this->steps)(9))->assertSessionHasErrors('steps');
        ($this->save)([])->assertSessionHasErrors('steps');

        expect($this->journal->publicationFlowSteps()->count())->toBe(8);
    });

    it('menolak judul kosong, ikon, dan warna di luar daftar', function () {
        ($this->save)(($this->steps)(1, ['title' => '']))->assertSessionHasErrors('steps.0.title');
        ($this->save)(($this->steps)(1, ['icon' => 'skull']))->assertSessionHasErrors('steps.0.icon');
        ($this->save)(($this->steps)(1, ['color' => '#ff0000']))->assertSessionHasErrors('steps.0.color');
    });

    it('mengembalikan alur ke bawaan', function () {
        ($this->save)(($this->steps)(2));

        $this->actingAs($this->admin)->post(route('journal.manage.flow.reset', $this->journal))->assertRedirect();

        expect($this->journal->publicationFlowSteps()->pluck('title')->all())->toBe(['Pengajuan', 'Review', 'Revisi', 'Publikasi']);
    });

    it('menyimpan saklar tampil dan sembunyi', function () {
        ($this->save)(($this->steps)(1), ['show_publication_flow' => 0]);
        expect($this->journal->fresh()->show_publication_flow)->toBeFalse();

        ($this->save)(($this->steps)(1), ['show_publication_flow' => 1]);
        expect($this->journal->fresh()->show_publication_flow)->toBeTrue();
    });
});

describe('otorisasi', function () {
    it('menolak tamu, peran lain, dan Admin Jurnal jurnal lain', function () {
        $other = Journal::factory()->create();

        $this->get(route('journal.manage.flow.edit', $this->journal))->assertRedirect();
        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))->get(route('journal.manage.flow.edit', $this->journal))->assertForbidden();
        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $other))
            ->put(route('journal.manage.flow.update', $this->journal), ['steps' => ($this->steps)(1)])->assertForbidden();

        expect($this->journal->publicationFlowSteps()->count())->toBe(0);
    });
});

describe('tampilan publik', function () {
    it('memakai empat langkah bawaan untuk jurnal yang belum mengatur alurnya', function () {
        $this->get(route('journal.home', $this->journal))
            ->assertOk()
            ->assertSee('Diagram alur publikasi')
            ->assertSeeInOrder(['Pengajuan', 'Review', 'Revisi', 'Publikasi']);
    });

    it('menampilkan langkah buatan admin sesuai urutan beserta nomornya', function () {
        ($this->save)([
            ['title' => 'Alfa', 'description' => 'Deskripsi alfa', 'icon' => 'send', 'color' => 'gold'],
            ['title' => 'Beta', 'description' => null, 'icon' => 'users', 'color' => 'ok'],
        ]);

        $this->get(route('journal.home', $this->journal))
            ->assertSeeInOrder(['Alfa', 'Deskripsi alfa', 'Beta'])
            ->assertDontSee('Pengajuan');
    });

    it('menyembunyikan seluruh bagian bila saklar dimatikan', function () {
        ($this->save)(($this->steps)(1), ['show_publication_flow' => 0]);

        $this->get(route('journal.home', $this->journal))->assertOk()->assertDontSee('Diagram alur publikasi');
    });

    it('mengabaikan alur milik jurnal lain', function () {
        $other = Journal::factory()->create();
        PublicationFlowStep::factory()->create(['journal_id' => $other->id, 'title' => 'LangkahJurnalLain']);

        $this->get(route('journal.home', $this->journal))->assertDontSee('LangkahJurnalLain');
    });
});

it('mengisi alur bawaan saat provisioning dan tidak menimpa alur yang sudah diatur', function () {
    $fresh = Journal::factory()->create();

    app(JournalProvisioner::class)->provision($fresh);
    expect($fresh->publicationFlowSteps()->count())->toBe(4);

    $fresh->publicationFlowSteps()->delete();
    PublicationFlowStep::factory()->create(['journal_id' => $fresh->id, 'title' => 'Satu-satunya']);

    app(JournalProvisioner::class)->provision($fresh);
    expect($fresh->publicationFlowSteps()->pluck('title')->all())->toBe(['Satu-satunya']);
});
