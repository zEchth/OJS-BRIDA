<?php

use App\Enums\RoleSlug;
use App\Models\Announcement;
use App\Models\Journal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

describe('kelola', function () {
    it('menyimpan draf tanpa tanggal terbit dan membersihkan isinya', function () {
        $this->actingAs($this->admin)->post(route('journal.manage.announcements.store', $this->journal), [
            'title' => 'Call for Papers', 'status' => 'draft', 'content' => '<p>Halo</p><script>alert(1)</script>',
        ])->assertSessionHasNoErrors();

        $announcement = Announcement::firstWhere('title', 'Call for Papers');

        expect($announcement->status())->toBe('draft')
            ->and($announcement->slug)->toBe('call-for-papers')
            ->and($announcement->content)->not->toContain('<script');
    });

    it('menerbitkan sekarang bila tanggal kosong dan membaca isian sebagai WITA', function () {
        $this->actingAs($this->admin)->post(route('journal.manage.announcements.store', $this->journal), [
            'title' => 'Terbit', 'status' => 'published',
        ]);
        expect(Announcement::firstWhere('title', 'Terbit')->status())->toBe('published');

        $this->actingAs($this->admin)->post(route('journal.manage.announcements.store', $this->journal), [
            'title' => 'Terjadwal', 'status' => 'published', 'published_at' => '2035-01-01T08:00',
        ]);

        $scheduled = Announcement::firstWhere('title', 'Terjadwal');
        expect($scheduled->status())->toBe('scheduled')
            ->and($scheduled->published_at->utc()->format('Y-m-d H:i'))->toBe('2035-01-01 00:00');
    });

    it('menolak kedaluwarsa sebelum terbit dan sampul yang tidak sah', function () {
        $this->actingAs($this->admin)->post(route('journal.manage.announcements.store', $this->journal), [
            'title' => 'X', 'status' => 'published', 'published_at' => '2030-01-02T08:00', 'expires_at' => '2030-01-01T08:00',
        ])->assertSessionHasErrors('expires_at');

        $this->actingAs($this->admin)->post(route('journal.manage.announcements.store', $this->journal), [
            'title' => 'X', 'status' => 'draft', 'cover' => UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml'),
        ])->assertSessionHasErrors('cover');

        $this->actingAs($this->admin)->post(route('journal.manage.announcements.store', $this->journal), [
            'title' => 'X', 'status' => 'draft', 'cover' => UploadedFile::fake()->image('a.jpg', 300, 300)->size(5121),
        ])->assertSessionHasErrors('cover');

        expect(Announcement::count())->toBe(0);
    });

    it('menolak tanggal di luar jangkauan penyimpanan basis data', function () {
        $this->actingAs($this->admin)->post(route('journal.manage.announcements.store', $this->journal), [
            'title' => 'Jauh', 'status' => 'published', 'published_at' => '2099-01-01T08:00',
        ])->assertSessionHasErrors('published_at');
    });

    it('membuat slug unik per jurnal tetapi boleh sama antar jurnal', function () {
        $other = Journal::factory()->create();

        foreach ([$this->journal, $this->journal, $other] as $journal) {
            Announcement::factory()->create(['journal_id' => $journal->id, 'title' => 'Sama']);
        }

        expect(Announcement::where('journal_id', $this->journal->id)->pluck('slug')->sort()->values()->all())->toBe(['sama', 'sama-2'])
            ->and(Announcement::where('journal_id', $other->id)->value('slug'))->toBe('sama');
    });

    it('mengubah, mengganti sampul, dan menghapus pengumuman beserta berkasnya', function () {
        $announcement = Announcement::factory()->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->admin)->put(route('journal.manage.announcements.update', [$this->journal, $announcement]), [
            'title' => 'Baru', 'status' => 'published', 'is_pinned' => 1, 'cover' => UploadedFile::fake()->image('a.jpg', 400, 300),
        ])->assertSessionHasNoErrors();

        $announcement->refresh();
        expect($announcement->title)->toBe('Baru')->and($announcement->is_pinned)->toBeTrue();
        Storage::disk('s3')->assertExists($announcement->cover_image);

        $cover = $announcement->cover_image;
        $this->actingAs($this->admin)->delete(route('journal.manage.announcements.destroy', [$this->journal, $announcement]));

        expect(Announcement::find($announcement->id))->toBeNull();
        Storage::disk('s3')->assertMissing($cover);
    });

    it('menampilkan status draf, terjadwal, terbit, dan kedaluwarsa di daftar kelola', function () {
        Announcement::factory()->draft()->create(['journal_id' => $this->journal->id]);
        Announcement::factory()->scheduled()->create(['journal_id' => $this->journal->id]);
        Announcement::factory()->expired()->create(['journal_id' => $this->journal->id]);

        $this->actingAs($this->admin)->get(route('journal.manage.announcements.index', $this->journal))
            ->assertOk()->assertSee('Draf')->assertSee('Terjadwal')->assertSee('Kedaluwarsa');
    });
});

describe('otorisasi dan isolasi', function () {
    it('menolak peran lain, tamu, dan Admin Jurnal jurnal lain', function () {
        $announcement = Announcement::factory()->create(['journal_id' => $this->journal->id]);
        $other        = Journal::factory()->create();
        $outsider     = userWithRole(RoleSlug::JournalAdmin, $other);

        $this->get(route('journal.manage.announcements.index', $this->journal))->assertRedirect();
        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))->get(route('journal.manage.announcements.index', $this->journal))->assertForbidden();
        $this->actingAs($outsider)->post(route('journal.manage.announcements.store', $this->journal), ['title' => 'X', 'status' => 'draft'])->assertForbidden();
        $this->actingAs($outsider)->delete(route('journal.manage.announcements.destroy', [$other, $announcement]))->assertNotFound();

        expect(Announcement::find($announcement->id))->not->toBeNull();
    });
});

describe('halaman publik', function () {
    it('hanya menampilkan yang terbit, sudah tiba waktunya, dan belum kedaluwarsa, tersemat paling atas', function () {
        Announcement::factory()->create(['journal_id' => $this->journal->id, 'title' => 'Biasa Terbit', 'published_at' => now()->subDay()]);
        Announcement::factory()->pinned()->create(['journal_id' => $this->journal->id, 'title' => 'Tersemat Lama', 'published_at' => now()->subMonth()]);
        Announcement::factory()->draft()->create(['journal_id' => $this->journal->id, 'title' => 'Judul Draf']);
        Announcement::factory()->scheduled()->create(['journal_id' => $this->journal->id, 'title' => 'Judul Terjadwal']);
        Announcement::factory()->expired()->create(['journal_id' => $this->journal->id, 'title' => 'Judul Kedaluwarsa']);

        $this->get(route('journal.announcements.index', $this->journal))
            ->assertOk()
            ->assertSeeInOrder(['Tersemat Lama', 'Biasa Terbit'])
            ->assertDontSee('Judul Draf')
            ->assertDontSee('Judul Terjadwal')
            ->assertDontSee('Judul Kedaluwarsa');
    });

    it('membagi daftar 10 per halaman', function () {
        Announcement::factory()->count(12)->create(['journal_id' => $this->journal->id]);

        $this->get(route('journal.announcements.index', $this->journal))->assertOk()->assertViewHas('announcements', fn ($p) => $p->count() === 10 && $p->total() === 12);
        $this->get(route('journal.announcements.index', $this->journal).'?page=2')->assertViewHas('announcements', fn ($p) => $p->count() === 2);
    });

    it('menampilkan pesan ramah saat kosong', function () {
        $this->get(route('journal.announcements.index', $this->journal))->assertOk()->assertSee('Belum ada pengumuman.');
    });

    it('membuka detail lewat slug dengan isi bersih, tetapi menolak draf, terjadwal, dan kedaluwarsa', function () {
        $visible = Announcement::factory()->create(['journal_id' => $this->journal->id, 'title' => 'Dibuka', 'content' => '<p>Isi <strong>tebal</strong></p><script>alert(1)</script>']);

        $this->get(route('journal.announcements.show', [$this->journal, $visible]))
            ->assertOk()->assertSee('<strong>tebal</strong>', false)->assertDontSee('<script>alert(1)', false);

        foreach (['draft', 'scheduled', 'expired'] as $state) {
            $hidden = Announcement::factory()->{$state}()->create(['journal_id' => $this->journal->id]);
            $this->get(route('journal.announcements.show', [$this->journal, $hidden]))->assertNotFound();
        }
    });

    it('tidak membuka pengumuman jurnal lain lewat slug', function () {
        $foreign = Announcement::factory()->create();

        $this->get('/j/'.$this->journal->slug.'/pengumuman/'.$foreign->slug)->assertNotFound();
    });

    it('menyajikan sampul hanya untuk pengumuman yang terlihat', function () {
        Storage::disk('s3')->put('journals/1/announcements/c.jpg', 'x');
        $visible = Announcement::factory()->create(['journal_id' => $this->journal->id, 'cover_image' => 'journals/1/announcements/c.jpg']);
        $draft   = Announcement::factory()->draft()->create(['journal_id' => $this->journal->id, 'cover_image' => 'journals/1/announcements/c.jpg']);

        $this->get(route('journal.announcements.cover', [$this->journal, $visible]))->assertOk();
        $this->get(route('journal.announcements.cover', [$this->journal, $draft]))->assertNotFound();
    });

    it('menandai menu Announcements aktif di daftar dan detail', function () {
        $announcement = Announcement::factory()->create(['journal_id' => $this->journal->id]);

        $this->get(route('journal.announcements.index', $this->journal))->assertSee('aria-current="page"', false);
        $this->get(route('journal.announcements.show', [$this->journal, $announcement]))->assertSee('aria-current="page"', false);
    });
});
