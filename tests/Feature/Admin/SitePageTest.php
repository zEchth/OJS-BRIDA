<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\SitePage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->sysAdmin = userWithRole(RoleSlug::SystemAdmin);

    $this->page = fn (string $slug) => SitePage::firstOrCreate(
        ['slug' => $slug],
        ['title' => ucfirst($slug), 'sort_order' => array_search($slug, SitePage::SLUGS, true) + 1, 'is_active' => false]
    );

    $this->save = fn (string $slug, array $data) => $this->actingAs($this->sysAdmin)->put(
        route('admin.site-pages.update', ($this->page)($slug)),
        array_merge(['title' => ucfirst($slug)], $data)
    );
});

describe('halaman otomatis', function () {
    it('menyediakan ketiga halaman portal dari migration', function () {
        expect(SitePage::whereIn('slug', SitePage::SLUGS)->count())->toBe(3);
    });

    it('menampilkan daftar tiga halaman dengan status dan aksi ubah, tanpa aksi hapus', function () {
        $this->actingAs($this->sysAdmin)->get(route('admin.site-pages.index'))
            ->assertOk()
            ->assertSee('Tentang')->assertSee('Legalitas')->assertSee('Akreditasi')
            ->assertSee(route('admin.site-pages.show', ($this->page)('tentang')), false)
            ->assertDontSee('Hapus');
    });

    it('tidak menyediakan rute hapus halaman portal', function () {
        $this->actingAs($this->sysAdmin)->delete('/admin/site-pages/'.($this->page)('tentang')->id)->assertStatus(405);
    });

    it('menampilkan menu Halaman Portal di sidebar Admin Sistem', function () {
        $this->actingAs($this->sysAdmin)->get(route('admin.site-pages.index'))->assertSee('Halaman Portal');
    });

    it('tidak menampilkan menu Kategori di sidebar Admin Sistem', function () {
        $this->actingAs($this->sysAdmin)->get(route('admin.site-pages.index'))->assertDontSee('Kategori');
    });
});

describe('sanitasi', function () {
    it('membuang script, event handler, dan tautan javascript tetapi mempertahankan tag aman', function () {
        ($this->save)('tentang', [
            'content'   => '<p>Halo <strong>dunia</strong><script>alert(1)</script></p><img src="/x.png" onerror="alert(2)"><a href="javascript:alert(3)">klik</a><h2>Judul</h2>',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $stored = ($this->page)('tentang')->fresh()->content;

        expect($stored)->not->toContain('<script')->not->toContain('onerror')->not->toContain('javascript:')
            ->toContain('<strong>dunia</strong>')->toContain('<h2>Judul</h2>');
    });

    it('menolak mengaktifkan halaman yang kontennya kosong', function () {
        ($this->save)('tentang', ['content' => '<p></p>', 'is_active' => 1])->assertSessionHasErrors('is_active');

        expect(($this->page)('tentang')->fresh()->is_active)->toBeFalse();
    });

    it('mewajibkan judul', function () {
        ($this->save)('tentang', ['title' => '', 'content' => '<p>x</p>'])->assertSessionHasErrors('title');
    });
});

describe('tampilan publik', function () {
    it('menampilkan isi halaman aktif dengan judulnya', function () {
        ($this->save)('tentang', ['title' => 'Tentang Kami', 'content' => '<p>Profil <em>portal</em></p>', 'is_active' => 1]);

        $this->get(route('site.tentang'))->assertOk()->assertSee('Tentang Kami')->assertSee('<em>portal</em>', false);
    });

    it('membersihkan lagi konten bermasalah yang tersimpan langsung di basis data', function () {
        ($this->page)('legalitas')->update(['content' => '<p>Aman</p><script>alert(1)</script>', 'is_active' => true]);

        $this->get(route('site.legalitas'))->assertOk()->assertSee('Aman')->assertDontSee('<script>alert(1)', false);
    });

    it('menampilkan pesan ramah, bukan 404, untuk halaman kosong atau nonaktif', function () {
        ($this->page)('tentang')->update(['content' => null, 'is_active' => false]);
        $this->get(route('site.tentang'))->assertOk()->assertSee('Halaman ini belum diisi.');

        ($this->page)('legalitas')->update(['content' => '<p>Rahasia nonaktif</p>', 'is_active' => false]);
        $this->get(route('site.legalitas'))->assertOk()->assertSee('Halaman ini belum diisi.')->assertDontSee('Rahasia nonaktif');
    });

    it('menautkan menu navbar portal dan menandai yang aktif', function () {
        $this->get(route('site.tentang'))
            ->assertSee('href="'.route('site.tentang').'"', false)
            ->assertSee('href="'.route('site.legalitas').'"', false)
            ->assertSee('aria-current="page"', false);
    });

    it('tidak mengubah navbar halaman jurnal', function () {
        $journal = Journal::factory()->create();

        $this->get(route('journal.home', $journal))->assertSee('Editorial Team')->assertDontSee('Legalitas');
    });
});

describe('unggah gambar', function () {
    it('menyimpan gambar di folder portal dan menyajikannya lewat rute publik', function () {
        $url = $this->actingAs($this->sysAdmin)
            ->postJson(route('admin.site-pages.image'), ['image' => UploadedFile::fake()->image('a.png', 600, 400)])
            ->assertOk()->json('url');

        $name = basename(parse_url($url, PHP_URL_PATH));

        Storage::disk('s3')->assertExists("site/page-images/{$name}");
        $this->get($url)->assertOk();
    });

    it('menolak tipe selain JPG, PNG, WEBP dan berkas di atas 5 MB', function () {
        $this->actingAs($this->sysAdmin)
            ->postJson(route('admin.site-pages.image'), ['image' => UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml')])
            ->assertJsonValidationErrors('image');

        $this->actingAs($this->sysAdmin)
            ->postJson(route('admin.site-pages.image'), ['image' => UploadedFile::fake()->image('a.jpg', 600, 400)->size(5121)])
            ->assertJsonValidationErrors('image');
    });

    it('tidak menyajikan berkas dengan nama di luar pola gambar', function () {
        $this->get(route('site.media', 'rahasia.txt'))->assertNotFound();
    });
});

describe('otorisasi', function () {
    it('menolak tamu dan peran selain Admin Sistem', function () {
        $journal = Journal::factory()->create();
        $page    = ($this->page)('tentang');
        $image   = ['image' => UploadedFile::fake()->image('a.png', 600, 400)];

        $this->get(route('admin.site-pages.index'))->assertRedirect();
        $this->putJson(route('admin.site-pages.update', $page), ['title' => 'X'])->assertUnauthorized();

        foreach ([RoleSlug::JournalAdmin, RoleSlug::Eic, RoleSlug::Author] as $role) {
            $user = userWithRole($role, $role === RoleSlug::Author ? null : $journal);

            $this->actingAs($user)->get(route('admin.site-pages.index'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.site-pages.update', $page), ['title' => 'Diubah', 'content' => '<p>x</p>', 'is_active' => 1])->assertForbidden();
            $this->actingAs($user)->postJson(route('admin.site-pages.image'), $image)->assertForbidden();
        }

        expect($page->fresh()->title)->not->toBe('Diubah');
    });
});

describe('halaman akreditasi', function () {
    it('menampilkan pengantar dan daftar jurnal aktif berakreditasi, berurutan, dengan tautan ke jurnal', function () {
        ($this->save)('akreditasi', ['content' => '<p>Pengantar akreditasi</p>', 'is_active' => 1]);

        $tiga = Journal::factory()->accredited(3)->create(['name' => 'Jurnal Tiga', 'issn' => '1111-2222']);
        $dua  = Journal::factory()->accredited(2)->create(['name' => 'Jurnal Dua', 'eissn' => '3333-4444']);
        $satu = Journal::factory()->accredited(2)->create(['name' => 'Jurnal Satu Beta']);
        Journal::factory()->create(['name' => 'Tanpa Akreditasi']);
        Journal::factory()->pending()->accredited(1)->create(['name' => 'Jurnal Belum Aktif']);
        Journal::factory()->accredited(1)->create(['name' => 'Jurnal Diarsipkan', 'status' => 'archived']);

        $this->get(route('site.akreditasi'))
            ->assertOk()
            ->assertSee('Pengantar akreditasi')
            ->assertSeeInOrder(['Jurnal Dua', 'SINTA 2', 'Jurnal Satu Beta', 'SINTA 2', 'Jurnal Tiga', 'SINTA 3'])
            ->assertSee('1111-2222')->assertSee('3333-4444')
            ->assertSee('href="'.route('journal.home', $tiga).'"', false)
            ->assertDontSee('Tanpa Akreditasi')->assertDontSee('Akreditasi Kosong')
            ->assertDontSee('Jurnal Belum Aktif')->assertDontSee('Jurnal Diarsipkan');
    });

    it('menampilkan pesan ramah saat tidak ada jurnal berakreditasi, dan tetap bisa dibuka saat halaman kosong', function () {
        ($this->page)('akreditasi')->update(['content' => null, 'is_active' => false]);

        $this->get(route('site.akreditasi'))
            ->assertOk()
            ->assertSee('Halaman ini belum diisi.')
            ->assertSee('Belum ada jurnal dengan peringkat akreditasi.');
    });

    it('menandai menu Akreditasi aktif dan tidak menampilkan daftar jurnal di halaman lain', function () {
        Journal::factory()->accredited(4)->create(['name' => 'Jurnal Terdaftar']);

        $this->get(route('site.akreditasi'))->assertSee('aria-current="page"', false)->assertSee('Jurnal Terdaftar');
        $this->get(route('site.tentang'))->assertDontSee('Jurnal Terdaftar');
    });
});

describe('detail halaman', function () {
    it('membuka detail hanya baca lebih dulu, dengan tombol Edit ke form ubah', function () {
        $page = ($this->page)('tentang');
        $page->update(['content' => '<p>Isi tentang portal</p>', 'is_active' => true]);

        $this->actingAs($this->sysAdmin)->get(route('admin.site-pages.index'))
            ->assertSee(route('admin.site-pages.show', $page), false);

        $this->actingAs($this->sysAdmin)->get(route('admin.site-pages.show', $page))
            ->assertOk()
            ->assertSee('Isi tentang portal')
            ->assertSee(route('admin.site-pages.edit', $page), false)
            ->assertDontSee('action="'.route('admin.site-pages.update', $page).'"', false);
    });

    it('kembali ke detail sesudah menyimpan', function () {
        $page = ($this->page)('legalitas');

        ($this->save)('legalitas', ['content' => '<p>Legal</p>', 'is_active' => 1])->assertRedirect(route('admin.site-pages.show', $page));
    });
});
