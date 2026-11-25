<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\JournalLink;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create(['status' => 'active']);
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

function linkPayload(array $extra = []): array
{
    return $extra + [
        'group'     => JournalLink::GROUP_INDEXING,
        'name'      => 'Google Scholar',
        'url'       => 'https://scholar.google.com/citations?user=abc',
        'is_active' => '1',
    ];
}

describe('kelola', function () {
    it('menampilkan kedua kelompok di tab Sidebar', function () {
        $this->actingAs($this->admin)
            ->get(route('journal.manage.links.index', $this->journal))
            ->assertOk()
            ->assertSee('Diindeks oleh')
            ->assertSee('Tools')
            ->assertSee('<title>Sidebar', false);
    });

    it('menambah tautan dengan logo di S3 dan urutan di akhir kelompok', function () {
        JournalLink::factory()->create(['journal_id' => $this->journal->id, 'sort_order' => 3]);

        $this->actingAs($this->admin)
            ->post(route('journal.manage.links.store', $this->journal), linkPayload(['image' => UploadedFile::fake()->image('scholar.png', 300, 100)]))
            ->assertRedirect(route('journal.manage.links.index', $this->journal))
            ->assertSessionHasNoErrors();

        $link = JournalLink::where('name', 'Google Scholar')->firstOrFail();

        expect($link->journal_id)->toBe($this->journal->id)
            ->and($link->sort_order)->toBe(4)
            ->and($link->image_path)->toStartWith("journals/{$this->journal->id}/links/");
        Storage::disk('s3')->assertExists($link->image_path);
    });

    it('menerima tautan tanpa logo', function () {
        $this->actingAs($this->admin)->post(route('journal.manage.links.store', $this->journal), linkPayload())->assertSessionHasNoErrors();

        expect(JournalLink::firstOrFail()->image_path)->toBeNull();
    });

    it('memvalidasi kelompok, tautan https, dan berkas logo', function (array $payload, string $field) {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.links.store', $this->journal), linkPayload($payload))
            ->assertSessionHasErrors($field);

        expect(JournalLink::count())->toBe(0);
    })->with([
        'kelompok asing' => [['group' => 'sponsor'], 'group'],
        'tanpa nama'     => [['name' => ''], 'name'],
        'bukan https'    => [['url' => 'http://scholar.google.com'], 'url'],
        'javascript'     => [['url' => 'javascript:alert(1)'], 'url'],
        'svg'            => [['image' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')], 'image'],
        'terlalu besar'  => [['image' => UploadedFile::fake()->image('besar.png')->size(2048)], 'image'],
    ]);

    it('membatasi jumlah tautan per kelompok', function () {
        JournalLink::factory()->count(JournalLink::MAX_PER_GROUP)->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->admin)
            ->post(route('journal.manage.links.store', $this->journal), linkPayload())
            ->assertSessionHasErrors('group');

        $this->actingAs($this->admin)
            ->post(route('journal.manage.links.store', $this->journal), linkPayload(['group' => JournalLink::GROUP_TOOLS]))
            ->assertSessionHasNoErrors();
    });

    it('mengganti logo dan menghapus berkas lama', function () {
        Storage::disk('s3')->put('journals/lama.png', 'x');
        $link = JournalLink::factory()->create(['journal_id' => $this->journal->id, 'image_path' => 'journals/lama.png']);

        $this->actingAs($this->admin)
            ->put(route('journal.manage.links.update', [$this->journal, $link]), linkPayload(['image' => UploadedFile::fake()->image('baru.png', 300, 100)]))
            ->assertSessionHasNoErrors();

        Storage::disk('s3')->assertMissing('journals/lama.png');
        Storage::disk('s3')->assertExists($link->fresh()->image_path);
    });

    it('menghapus logo tanpa mengganti dan memindah kelompok ke urutan akhir', function () {
        Storage::disk('s3')->put('journals/lama.png', 'x');
        JournalLink::factory()->tools()->create(['journal_id' => $this->journal->id, 'sort_order' => 5]);
        $link = JournalLink::factory()->create(['journal_id' => $this->journal->id, 'image_path' => 'journals/lama.png']);

        $this->actingAs($this->admin)
            ->put(route('journal.manage.links.update', [$this->journal, $link]), linkPayload(['group' => JournalLink::GROUP_TOOLS, 'remove_image' => '1']))
            ->assertSessionHasNoErrors();

        expect($link->fresh())
            ->image_path->toBeNull()
            ->group->toBe(JournalLink::GROUP_TOOLS)
            ->sort_order->toBe(6);
        Storage::disk('s3')->assertMissing('journals/lama.png');
    });

    it('menukar urutan hanya di dalam kelompok yang sama', function () {
        $first  = JournalLink::factory()->create(['journal_id' => $this->journal->id, 'name' => 'Pertama', 'sort_order' => 1]);
        $second = JournalLink::factory()->create(['journal_id' => $this->journal->id, 'name' => 'Kedua', 'sort_order' => 2]);
        $tool   = JournalLink::factory()->tools()->create(['journal_id' => $this->journal->id, 'sort_order' => 1]);

        $this->actingAs($this->admin)->post(route('journal.manage.links.move', [$this->journal, $second]), ['direction' => 'up']);

        expect($second->fresh()->sort_order)->toBe(1)
            ->and($first->fresh()->sort_order)->toBe(2)
            ->and($tool->fresh()->sort_order)->toBe(1);
    });

    it('memindah tautan ke posisi tujuan lewat daftar seret, hanya di kelompoknya', function () {
        $links = collect(range(1, 3))->map(fn ($i) => JournalLink::factory()->create(['journal_id' => $this->journal->id, 'sort_order' => $i]));
        $tool  = JournalLink::factory()->tools()->create(['journal_id' => $this->journal->id, 'sort_order' => 1]);

        $this->actingAs($this->admin)->postJson(route('journal.manage.links.move', [$this->journal, $links[0]]), ['position' => 2])->assertNoContent();

        expect($links->map(fn ($link) => $link->fresh()->sort_order)->all())->toBe([2, 1, 3])
            ->and($tool->fresh()->sort_order)->toBe(1);
    });

    it('menghapus tautan beserta logonya', function () {
        Storage::disk('s3')->put('journals/logo.png', 'x');
        $link = JournalLink::factory()->create(['journal_id' => $this->journal->id, 'image_path' => 'journals/logo.png']);

        $this->actingAs($this->admin)->delete(route('journal.manage.links.destroy', [$this->journal, $link]))->assertRedirect();

        expect(JournalLink::count())->toBe(0);
        Storage::disk('s3')->assertMissing('journals/logo.png');
    });

    it('menolak pengguna selain Admin Jurnal dan tautan milik jurnal lain', function () {
        $other     = Journal::factory()->create();
        $otherLink = JournalLink::factory()->create(['journal_id' => $other->id]);

        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))
            ->get(route('journal.manage.links.index', $this->journal))
            ->assertForbidden();

        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $other))
            ->post(route('journal.manage.links.store', $this->journal), linkPayload())
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('journal.manage.links.destroy', [$this->journal, $otherLink]))
            ->assertNotFound();

        expect($otherLink->fresh())->not->toBeNull();
    });
});

describe('sidebar publik', function () {
    it('menampilkan logo aktif per kelompok dengan teks alternatif dan tautan di tab baru', function () {
        Storage::disk('s3')->put('journals/scholar.png', 'png');
        JournalLink::factory()->create(['journal_id' => $this->journal->id, 'name' => 'Google Scholar', 'url' => 'https://scholar.google.com', 'image_path' => 'journals/scholar.png']);
        JournalLink::factory()->tools()->create(['journal_id' => $this->journal->id, 'name' => 'Mendeley', 'url' => 'https://www.mendeley.com']);
        JournalLink::factory()->tools()->inactive()->create(['journal_id' => $this->journal->id, 'name' => 'Alat Lama']);

        $this->get(route('journal.home', $this->journal))
            ->assertOk()
            ->assertSeeInOrder(['Diindeks oleh', 'Google Scholar', 'Tools', 'Mendeley'])
            ->assertSee('alt="Google Scholar"', false)
            ->assertSee('href="https://www.mendeley.com" target="_blank" rel="noopener noreferrer"', false)
            ->assertDontSee('Alat Lama')
            ->assertDontSee('Alat pendukung untuk penulis');
    });

    it('menyembunyikan kelompok tanpa tautan aktif', function () {
        JournalLink::factory()->tools()->create(['journal_id' => $this->journal->id, 'name' => 'Zotero']);

        $this->get(route('journal.home', $this->journal))
            ->assertSee('Zotero')
            ->assertDontSee('Diindeks oleh');
    });

    it('menyajikan logo lewat controller dan 404 untuk tautan jurnal lain atau tanpa logo', function () {
        Storage::disk('s3')->put('journals/scholar.png', 'png');
        $link      = JournalLink::factory()->create(['journal_id' => $this->journal->id, 'image_path' => 'journals/scholar.png']);
        $noImage   = JournalLink::factory()->create(['journal_id' => $this->journal->id]);
        $otherLink = JournalLink::factory()->create(['image_path' => 'journals/scholar.png']);

        $this->get(route('journal.link.image', [$this->journal, $link]))->assertOk();
        $this->get(route('journal.link.image', [$this->journal, $noImage]))->assertNotFound();
        $this->get(route('journal.link.image', [$this->journal, $otherLink]))->assertNotFound();
    });
});
