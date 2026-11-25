<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\JournalPage;
use App\Services\JournalProvisioner;
use App\Support\RichText;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->page    = JournalPage::create([
        'journal_id' => $this->journal->id, 'slug' => 'about', 'title' => 'About', 'sort_order' => 1, 'is_active' => false,
    ]);

    $this->save = fn (array $data) => $this->actingAs($this->admin)->put(
        route('journal.manage.pages.update', [$this->journal, $this->page]),
        array_merge(['title' => 'About', 'sort_order' => 1], $data)
    );
});

describe('sanitasi', function () {
    it('membuang script, event handler, dan tautan javascript tetapi mempertahankan tag aman', function () {
        $html = '<p class="ta-center">Halo <strong>dunia</strong><script>alert(1)</script></p>'
            .'<img src="/x.png" onerror="alert(2)"><a href="javascript:alert(3)">klik</a>'
            .'<a href="https://contoh.id">aman</a><h2>Judul</h2><ul><li>satu</li></ul>';

        ($this->save)(['content' => $html, 'is_active' => 1])->assertSessionHasNoErrors();

        $stored = $this->page->fresh()->content;

        expect($stored)
            ->not->toContain('<script')
            ->not->toContain('onerror')
            ->not->toContain('javascript:')
            ->toContain('<strong>dunia</strong>')
            ->toContain('<h2>Judul</h2>')
            ->toContain('href="https://contoh.id"')
            ->toContain('rel="noopener noreferrer"')
            ->toContain('class="ta-center"');
    });

    it('menganggap konten tanpa teks atau gambar sebagai kosong', function () {
        expect(RichText::sanitize('<p></p>'))->toBeNull()
            ->and(RichText::sanitize('<p><img src="/a.png"></p>'))->not->toBeNull();
    });

    it('menolak mengaktifkan halaman yang kontennya kosong setelah dibersihkan', function () {
        ($this->save)(['content' => '<p></p><script>x</script>', 'is_active' => 1])->assertSessionHasErrors('is_active');

        expect($this->page->fresh()->is_active)->toBeFalse();
    });
});

describe('tampilan publik', function () {
    it('menampilkan konten yang sudah bersih pada halaman aktif', function () {
        ($this->save)(['content' => '<p>Profil <em>jurnal</em></p>', 'is_active' => 1]);

        $this->get(route('journal.page', [$this->journal, 'about']))
            ->assertOk()
            ->assertSee('<em>jurnal</em>', false);
    });

    it('membersihkan lagi konten bermasalah yang tersimpan langsung di basis data', function () {
        $this->page->update(['content' => '<p>Aman</p><script>alert(1)</script>', 'is_active' => true]);

        $this->get(route('journal.page', [$this->journal, 'about']))
            ->assertOk()
            ->assertSee('Aman')
            ->assertDontSee('<script>alert(1)', false);
    });

    it('menampilkan pesan ramah, bukan 404, untuk About yang belum diisi atau diaktifkan', function () {
        $this->get(route('journal.page', [$this->journal, 'about']))
            ->assertOk()
            ->assertSee('Halaman ini belum diisi.');

        $this->page->delete();

        $this->get(route('journal.page', [$this->journal, 'about']))->assertOk();
    });

    it('tetap 404 untuk halaman lain yang nonaktif', function () {
        JournalPage::create(['journal_id' => $this->journal->id, 'slug' => 'reviewers', 'title' => 'Reviewers', 'sort_order' => 2, 'is_active' => false]);

        $this->get(route('journal.page', [$this->journal, 'reviewers']))->assertNotFound();
    });

    it('menautkan menu About di navbar jurnal dan menandainya aktif', function () {
        $this->get(route('journal.page', [$this->journal, 'about']))
            ->assertSee('href="'.route('journal.page', [$this->journal, 'about']).'"', false)
            ->assertSee('aria-current="page"', false);
    });
});

describe('halaman About standar', function () {
    it('dibuat lewat provisioning dan melengkapi jurnal lama', function () {
        $other = Journal::factory()->create();

        app(JournalProvisioner::class)->provision($other);

        expect(JournalPage::where('journal_id', $other->id)->where('slug', 'about')->exists())->toBeTrue();

        JournalPage::where('journal_id', $other->id)->where('slug', 'about')->delete();

        expect(app(JournalProvisioner::class)->ensurePages($other))->toBe(1);
    });
});

describe('unggah gambar', function () {
    it('menyimpan gambar di folder jurnal dan menyajikannya lewat route publik', function () {
        $response = $this->actingAs($this->admin)
            ->postJson(route('journal.manage.pages.image', $this->journal), ['image' => UploadedFile::fake()->image('a.png', 600, 400)])
            ->assertOk();

        $url  = $response->json('url');
        $name = basename(parse_url($url, PHP_URL_PATH));

        Storage::disk('s3')->assertExists("journals/{$this->journal->id}/page-images/{$name}");

        $this->get($url)->assertOk();
    });

    it('menolak tipe selain JPG, PNG, WEBP dan berkas di atas 5 MB', function () {
        $this->actingAs($this->admin)
            ->postJson(route('journal.manage.pages.image', $this->journal), ['image' => UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml')])
            ->assertJsonValidationErrors('image');

        $this->actingAs($this->admin)
            ->postJson(route('journal.manage.pages.image', $this->journal), ['image' => UploadedFile::fake()->image('a.jpg', 600, 400)->size(5121)])
            ->assertJsonValidationErrors('image');
    });

    it('hanya untuk Admin Jurnal jurnal itu', function () {
        $file  = ['image' => UploadedFile::fake()->image('a.png', 600, 400)];
        $other = Journal::factory()->create();

        $this->postJson(route('journal.manage.pages.image', $this->journal), $file)->assertUnauthorized();

        $this->actingAs(userWithRole(RoleSlug::Author, $this->journal))
            ->postJson(route('journal.manage.pages.image', $this->journal), $file)->assertForbidden();

        $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $other))
            ->postJson(route('journal.manage.pages.image', $this->journal), $file)->assertForbidden();
    });

    it('tidak menyajikan berkas dengan nama di luar pola gambar', function () {
        $this->get(route('journal.media', [$this->journal, 'rahasia.txt']))->assertNotFound();
    });
});

it('mengonversi Markdown lama menjadi HTML bersih lewat migrasi', function () {
    $this->page->update(['content' => "## Judul\n\n**tebal** <script>x</script>"]);

    (require database_path('migrations/2026_11_08_000001_convert_journal_pages_markdown_to_html.php'))->up();

    expect($this->page->fresh()->content)->toContain('<h2>Judul</h2>')->toContain('<strong>tebal</strong>')->not->toContain('<script');
});

describe('urutan Quick Menu', function () {
    it('memindah halaman ke posisi tujuan lewat daftar seret dan menyusun ulang urutan 1..n', function () {
        $second = JournalPage::create(['journal_id' => $this->journal->id, 'slug' => 'scope', 'title' => 'Scope', 'sort_order' => 5, 'is_active' => false]);
        $third  = JournalPage::create(['journal_id' => $this->journal->id, 'slug' => 'contact', 'title' => 'Contact', 'sort_order' => 9, 'is_active' => false]);

        $this->actingAs($this->admin)
            ->postJson(route('journal.manage.pages.move', [$this->journal, $third]), ['position' => 1])
            ->assertNoContent();

        expect(JournalPage::where('journal_id', $this->journal->id)->orderBy('sort_order')->pluck('slug')->all())->toBe(['contact', 'about', 'scope'])
            ->and(JournalPage::where('journal_id', $this->journal->id)->orderBy('sort_order')->pluck('sort_order')->all())->toBe([1, 2, 3]);
    });

    it('menampilkan pegangan seret, tanpa kolom isian urutan di form ubah', function () {
        $this->actingAs($this->admin)->get(route('journal.manage.pages.index', $this->journal))
            ->assertOk()
            ->assertSee('data-reorder-handle', false)
            ->assertDontSee('name="sort_order"', false);
    });

    it('tetap menyimpan halaman tanpa mengirim urutan', function () {
        $this->actingAs($this->admin)
            ->put(route('journal.manage.pages.update', [$this->journal, $this->page]), ['title' => 'Tentang'])
            ->assertSessionHasNoErrors();

        expect($this->page->fresh()->title)->toBe('Tentang')->and($this->page->fresh()->sort_order)->toBe(1);
    });
});
