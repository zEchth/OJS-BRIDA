<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

function uploadCover(object $test, Journal $journal, UploadedFile $file): void
{
    $test->actingAs(userWithRole(RoleSlug::JournalAdmin, $journal))
        ->post(route('journal.manage.cover.update', $journal), ['cover' => $file]);
}

describe('unggah', function () {
    it('menyimpan sampul di path jurnal dan menggantikan sampul lama', function () {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.cover.update', $this->journal), ['cover' => UploadedFile::fake()->image('a.jpg', 600, 800)])
            ->assertSessionHasNoErrors();

        $first = $this->journal->fresh()->cover_image;
        expect($first)->toStartWith("journals/{$this->journal->id}/cover/");
        Storage::disk('s3')->assertExists($first);

        $this->actingAs($this->admin)
            ->post(route('journal.manage.cover.update', $this->journal), ['cover' => UploadedFile::fake()->image('b.png', 600, 800)])
            ->assertSessionHasNoErrors();

        $second = $this->journal->fresh()->cover_image;
        expect($second)->not->toBe($first);
        Storage::disk('s3')->assertMissing($first);
        Storage::disk('s3')->assertExists($second);
    });

    it('menolak berkas yang bukan gambar JPG, PNG, atau WEBP', function (UploadedFile $file) {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.cover.update', $this->journal), ['cover' => $file])
            ->assertSessionHasErrors('cover');

        expect($this->journal->fresh()->cover_image)->toBeNull();
    })->with([
        'pdf' => fn () => UploadedFile::fake()->create('a.pdf', 10),
        'gif' => fn () => UploadedFile::fake()->image('a.gif', 600, 800),
        'svg' => fn () => UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml'),
    ]);

    it('menolak gambar lebih dari 5 MB', function () {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.cover.update', $this->journal), ['cover' => UploadedFile::fake()->image('a.jpg', 600, 800)->size(5121)])
            ->assertSessionHasErrors('cover');
    });

    it('menolak gambar lebih kecil dari 300 x 400 piksel', function () {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.cover.update', $this->journal), ['cover' => UploadedFile::fake()->image('a.jpg', 200, 300)])
            ->assertSessionHasErrors('cover');
    });
});

describe('hapus', function () {
    it('menghapus berkas dan mengosongkan kolom sampul', function () {
        uploadCover($this, $this->journal, UploadedFile::fake()->image('a.jpg', 600, 800));
        $path = $this->journal->fresh()->cover_image;

        $this->actingAs($this->admin)
            ->delete(route('journal.manage.cover.destroy', $this->journal))
            ->assertRedirect();

        expect($this->journal->fresh()->cover_image)->toBeNull();
        Storage::disk('s3')->assertMissing($path);
    });
});

describe('penyajian publik', function () {
    it('men-stream sampul dengan header cache dan ETag', function () {
        uploadCover($this, $this->journal, UploadedFile::fake()->image('a.jpg', 600, 800));

        $response = $this->get(route('journal.cover', $this->journal))->assertOk();

        expect($response->headers->get('Cache-Control'))->toContain('public')
            ->and($response->headers->get('ETag'))->not->toBeNull();

        $this->get(route('journal.cover', $this->journal), ['If-None-Match' => $response->headers->get('ETag')])
            ->assertStatus(304);
    });

    it('menjawab 404 bila jurnal belum punya sampul', function () {
        $this->get(route('journal.cover', $this->journal))->assertNotFound();
    });

    it('menjawab 404 untuk jurnal yang belum aktif', function () {
        $pending = Journal::factory()->pending()->create(['cover_image' => 'journals/x/cover/a.jpg']);

        $this->get(route('journal.cover', $pending))->assertNotFound();
    });

    it('memakai gambar sampul di beranda bila ada dan gradien bila tidak ada', function () {
        $this->get(route('journal.home', $this->journal))->assertDontSee('/sampul?v=', false);

        uploadCover($this, $this->journal, UploadedFile::fake()->image('a.jpg', 600, 800));

        $this->get(route('journal.home', $this->journal))->assertSee('/sampul?v=', false);
    });
});

describe('otorisasi', function () {
    it('menolak peran selain Admin Jurnal mengubah sampul', function () {
        $author = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($author)
            ->post(route('journal.manage.cover.update', $this->journal), ['cover' => UploadedFile::fake()->image('a.jpg', 600, 800)])
            ->assertForbidden();

        expect($this->journal->fresh()->cover_image)->toBeNull();
    });
});
