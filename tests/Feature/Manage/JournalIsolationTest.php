<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\JournalPage;
use App\Models\JournalTemplate;
use App\Models\ManuscriptType;
use App\Models\Section;
use App\Models\SubmissionRequirement;
use App\Models\User;
use App\Models\UserJournalRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/*
| Admin Jurnal A memakai URL jurnal A (/j/{a}/manage/...) tetapi mengirim ID data milik $owner.
| Bila $owner jurnal lain, aplikasi wajib menjawab 404 dan tidak mengubah apa pun.
*/

/**
 * @return array{method: string, url: string, payload: array<string, mixed>, target: Model}
 */
function manageRequest(string $case, Journal $urlJournal, Journal $owner): array
{
    $section = fn () => Section::factory()->for($owner)->create();

    [$method, $route, $target, $payload] = match ($case) {
        'ubah seksi (form)'   => ['get', 'sections.edit', $section(), []],
        'ubah seksi'          => ['put', 'sections.update', $section(), ['name' => 'Diubah']],
        'hapus seksi'         => ['delete', 'sections.destroy', $section(), []],
        'tambah editor seksi' => ['post', 'sections.editors.store', $section(), [
            'user_id' => userWithRole(RoleSlug::SectionEditor, $owner)->id,
        ]],
        'ubah jenis naskah (form)' => ['get', 'types.edit', ManuscriptType::factory()->for($owner)->create(), []],
        'ubah jenis naskah'        => ['put', 'types.update', ManuscriptType::factory()->for($owner)->create(), ['name' => 'Diubah']],
        'hapus jenis naskah'       => ['delete', 'types.destroy', ManuscriptType::factory()->for($owner)->create(), []],
        'ubah halaman (form)'      => ['get', 'pages.edit', journalPage($owner), []],
        'ubah halaman'             => ['put', 'pages.update', journalPage($owner), ['title' => 'Diubah', 'sort_order' => 1]],
        'hapus halaman'            => ['delete', 'pages.destroy', journalPage($owner), []],
        'ubah persyaratan (form)'  => ['get', 'requirements.edit', requirement($owner), []],
        'ubah persyaratan'         => ['put', 'requirements.update', requirement($owner), ['content' => 'Diubah']],
        'pindah persyaratan'       => ['post', 'requirements.move', requirement($owner), ['direction' => 'up']],
        'hapus persyaratan'        => ['delete', 'requirements.destroy', requirement($owner), []],
        'ubah template (form)'     => ['get', 'templates.edit', JournalTemplate::factory()->for($owner)->create(), []],
        'ubah template'            => ['put', 'templates.update', JournalTemplate::factory()->for($owner)->create(), ['label' => 'Diubah']],
        'hapus template'           => ['delete', 'templates.destroy', JournalTemplate::factory()->for($owner)->create(), []],
        'setujui anggota'          => ['post', 'members.approve', assignment($owner, 'pending'), []],
        'tolak anggota'            => ['post', 'members.reject', assignment($owner, 'pending'), []],
        'aktif/nonaktif anggota'   => ['patch', 'members.toggle', assignment($owner, 'active'), []],
        'hapus anggota'            => ['delete', 'members.destroy', assignment($owner, 'active'), []],
    };

    return [
        'method'  => $method,
        'url'     => route("journal.manage.{$route}", [$urlJournal, $target]),
        'payload' => $payload,
        'target'  => $target,
    ];
}

function journalPage(Journal $journal): JournalPage
{
    return JournalPage::create(['journal_id' => $journal->id, 'slug' => fake()->unique()->slug(2), 'title' => 'Halaman', 'is_active' => false]);
}

function requirement(Journal $journal): SubmissionRequirement
{
    SubmissionRequirement::create(['journal_id' => $journal->id, 'content' => 'Butir pertama', 'sort_order' => 1]);

    return SubmissionRequirement::create(['journal_id' => $journal->id, 'content' => 'Butir kedua', 'sort_order' => 2]);
}

/** @param 'pending'|'active' $status */
function assignment(Journal $journal, string $status): UserJournalRole
{
    return grantRole(User::factory()->create(), RoleSlug::Reviewer, $journal, $status);
}

beforeEach(function () {
    Storage::fake('s3');
    $this->journal      = Journal::factory()->create();
    $this->otherJournal = Journal::factory()->create();
    $this->admin        = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

dataset('route kelola ber-ID', [
    'ubah seksi (form)', 'ubah seksi', 'hapus seksi', 'tambah editor seksi',
    'ubah jenis naskah (form)', 'ubah jenis naskah', 'hapus jenis naskah',
    'ubah halaman (form)', 'ubah halaman', 'hapus halaman',
    'ubah persyaratan (form)', 'ubah persyaratan', 'pindah persyaratan', 'hapus persyaratan',
    'ubah template (form)', 'ubah template', 'hapus template',
    'setujui anggota', 'tolak anggota', 'aktif/nonaktif anggota', 'hapus anggota',
]);

it('menjawab 404 dan tidak mengubah data bila ID milik jurnal lain', function (string $case) {
    $request       = manageRequest($case, $this->journal, $this->otherJournal);
    $before        = $request['target']->fresh()->getAttributes();
    $editorsBefore = $request['target'] instanceof Section ? $request['target']->editors()->count() : null;

    $this->actingAs($this->admin)
        ->{$request['method']}($request['url'], $request['payload'])
        ->assertNotFound();

    expect($request['target']->fresh()?->getAttributes())->toBe($before);

    if ($editorsBefore !== null) {
        expect($request['target']->editors()->count())->toBe($editorsBefore);
    }
})->with('route kelola ber-ID');

it('tetap melayani ID milik jurnal sendiri', function (string $case) {
    $request = manageRequest($case, $this->journal, $this->journal);

    $response = $this->actingAs($this->admin)
        ->{$request['method']}($request['url'], $request['payload']);

    expect($response->status())->toBeIn([200, 302]);
    $response->assertSessionHasNoErrors();
})->with('route kelola ber-ID');

describe('editor seksi', function () {
    it('menjawab 404 saat menghapus editor seksi milik jurnal lain', function () {
        $section = Section::factory()->for($this->otherJournal)->create();
        $editor  = userWithRole(RoleSlug::SectionEditor, $this->otherJournal);
        $section->editors()->attach($editor);

        $this->actingAs($this->admin)
            ->delete(route('journal.manage.sections.editors.destroy', [$this->journal, $section, $editor]))
            ->assertNotFound();

        expect($section->editors()->whereKey($editor->id)->exists())->toBeTrue();
    });

    it('menjawab 404 saat menghapus pengguna yang bukan editor seksi tersebut', function () {
        $section  = Section::factory()->for($this->journal)->create();
        $stranger = userWithRole(RoleSlug::SectionEditor, $this->journal);

        $this->actingAs($this->admin)
            ->delete(route('journal.manage.sections.editors.destroy', [$this->journal, $section, $stranger]))
            ->assertNotFound();
    });

    it('menghapus editor dari seksi jurnal sendiri', function () {
        $section = Section::factory()->for($this->journal)->create();
        $editor  = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $section->editors()->attach($editor);

        $this->actingAs($this->admin)
            ->delete(route('journal.manage.sections.editors.destroy', [$this->journal, $section, $editor]))
            ->assertRedirect();

        expect($section->editors()->whereKey($editor->id)->exists())->toBeFalse();
    });
});
