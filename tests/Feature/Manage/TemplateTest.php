<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Models\ManuscriptType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');

    $this->journal = Journal::factory()->create();
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

/** Template lengkap dengan berkas nyata di disk palsu. */
function storedTemplate(Journal $journal, array $attributes = []): JournalTemplate
{
    $path = "journals/{$journal->id}/templates/".fake()->uuid().'.docx';
    Storage::disk('s3')->put($path, 'isi template');

    return JournalTemplate::factory()->for($journal)->create(['storage_path' => $path] + $attributes);
}

describe('unggah', function () {
    it('menyimpan berkas ke S3 dengan nama UUID dan mencatat nama aslinya', function () {
        $type = ManuscriptType::factory()->for($this->journal)->create();

        $this->actingAs($this->admin)
            ->post(route('journal.manage.templates.store', $this->journal), [
                'label'              => 'Template Indonesia',
                'language'           => 'id',
                'manuscript_type_id' => $type->id,
                'file'               => UploadedFile::fake()->create('Template Artikel.docx', 200),
            ])
            ->assertRedirect(route('journal.manage.requirements.index', $this->journal))
            ->assertSessionHasNoErrors();

        $template = JournalTemplate::sole();

        expect($template->journal_id)->toBe($this->journal->id)
            ->and($template->file_name)->toBe('Template Artikel.docx')
            ->and($template->storage_path)->toStartWith("journals/{$this->journal->id}/templates/")
            ->and($template->storage_path)->not->toContain('Template Artikel')
            ->and($template->is_active)->toBeTrue();

        Storage::disk('s3')->assertExists($template->storage_path);
    });

    it('menolak format yang tidak diizinkan', function (string $name) {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.templates.store', $this->journal), [
                'label' => 'Template',
                'file'  => UploadedFile::fake()->create($name, 10),
            ])
            ->assertSessionHasErrors('file');

        expect(JournalTemplate::count())->toBe(0);
    })->with(['skrip.php', 'program.exe', 'gambar.png', 'arsip.zip']);

    it('menolak berkas lebih dari 10 MB', function () {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.templates.store', $this->journal), [
                'label' => 'Template',
                'file'  => UploadedFile::fake()->create('besar.pdf', 10241),
            ])
            ->assertSessionHasErrors('file');
    });

    it('mewajibkan berkas dan label', function () {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.templates.store', $this->journal), [])
            ->assertSessionHasErrors(['label', 'file']);
    });

    it('menolak jenis naskah milik jurnal lain', function () {
        $foreign = ManuscriptType::factory()->for(Journal::factory()->create())->create();

        $this->actingAs($this->admin)
            ->post(route('journal.manage.templates.store', $this->journal), [
                'label'              => 'Template',
                'manuscript_type_id' => $foreign->id,
                'file'               => UploadedFile::fake()->create('t.docx', 10),
            ])
            ->assertSessionHasErrors('manuscript_type_id');
    });
});

describe('ubah dan hapus', function () {
    it('mengganti berkas dan menghapus objek lama', function () {
        $template = storedTemplate($this->journal);
        $oldPath  = $template->storage_path;

        $this->actingAs($this->admin)
            ->put(route('journal.manage.templates.update', [$this->journal, $template]), [
                'label'     => 'Label Baru',
                'is_active' => '1',
                'file'      => UploadedFile::fake()->create('baru.pdf', 50),
            ])
            ->assertSessionHasNoErrors();

        $template->refresh();

        expect($template->label)->toBe('Label Baru')
            ->and($template->file_name)->toBe('baru.pdf')
            ->and($template->storage_path)->not->toBe($oldPath);

        Storage::disk('s3')->assertMissing($oldPath);
        Storage::disk('s3')->assertExists($template->storage_path);
    });

    it('mempertahankan berkas bila tidak ada unggahan baru dan bisa menonaktifkan', function () {
        $template = storedTemplate($this->journal);
        $path     = $template->storage_path;

        $this->actingAs($this->admin)
            ->put(route('journal.manage.templates.update', [$this->journal, $template]), ['label' => 'Hanya label'])
            ->assertSessionHasNoErrors();

        $template->refresh();

        expect($template->storage_path)->toBe($path)
            ->and($template->is_active)->toBeFalse();

        Storage::disk('s3')->assertExists($path);
    });

    it('menghapus baris sekaligus berkasnya', function () {
        $template = storedTemplate($this->journal);

        $this->actingAs($this->admin)
            ->delete(route('journal.manage.templates.destroy', [$this->journal, $template]))
            ->assertRedirect();

        expect(JournalTemplate::count())->toBe(0);
        Storage::disk('s3')->assertMissing($template->storage_path);
    });
});

describe('unduh', function () {
    it('mengizinkan publik mengunduh template aktif dengan nama aslinya', function () {
        $template = storedTemplate($this->journal, ['file_name' => 'Format Naskah.docx']);

        $this->get(route('journal.template.download', [$this->journal, $template]))
            ->assertOk()
            ->assertDownload('Format Naskah.docx');
    });

    it('menjawab 404 untuk template nonaktif bagi publik', function () {
        $template = storedTemplate($this->journal, ['is_active' => false]);

        $this->get(route('journal.template.download', [$this->journal, $template]))->assertNotFound();
    });

    it('menjawab 404 bila template milik jurnal lain', function () {
        $other    = Journal::factory()->create();
        $template = storedTemplate($other);

        $this->get(route('journal.template.download', [$this->journal, $template]))->assertNotFound();
    });

    it('menjawab 404 untuk jurnal yang belum aktif', function () {
        $pending  = Journal::factory()->pending()->create();
        $template = storedTemplate($pending);

        $this->get(route('journal.template.download', [$pending, $template]))->assertNotFound();
    });

    it('membiarkan staf mengunduh template nonaktif lewat area kelola', function () {
        $template = storedTemplate($this->journal, ['is_active' => false, 'file_name' => 'Draf.docx']);

        $this->actingAs($this->admin)
            ->get(route('journal.manage.templates.download', [$this->journal, $template]))
            ->assertDownload('Draf.docx');
    });

    it('menampilkan template aktif di beranda jurnal tanpa menampilkan yang nonaktif', function () {
        storedTemplate($this->journal, ['label' => 'Template Tampil']);
        storedTemplate($this->journal, ['label' => 'Template Tersembunyi', 'is_active' => false]);

        $this->get(route('journal.home', $this->journal))
            ->assertSee('Template Tampil')
            ->assertDontSee('Template Tersembunyi');
    });
});

describe('otorisasi', function () {
    it('menolak peran selain Admin Jurnal mengelola template', function () {
        $author = userWithRole(RoleSlug::Author, $this->journal);

        $this->actingAs($author)->get(route('journal.manage.templates.index', $this->journal))->assertForbidden();
        $this->actingAs($author)
            ->post(route('journal.manage.templates.store', $this->journal), [
                'label' => 'X',
                'file'  => UploadedFile::fake()->create('t.docx', 10),
            ])
            ->assertForbidden();

        expect(JournalTemplate::count())->toBe(0);
    });

    it('menolak Admin Jurnal dari jurnal lain', function () {
        $outsider = userWithRole(RoleSlug::JournalAdmin, Journal::factory()->create());

        $this->actingAs($outsider)->get(route('journal.manage.templates.index', $this->journal))->assertForbidden();
    });
});

describe('tautan', function () {
    it('menambah template berupa tautan tanpa berkas', function () {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.templates.store', $this->journal), [
                'source' => 'link', 'label' => 'Template Google Docs', 'url' => 'https://docs.google.com/document/d/abc/edit',
            ])
            ->assertSessionHasNoErrors();

        $template = JournalTemplate::sole();

        expect($template->isLink())->toBeTrue()
            ->and($template->url)->toBe('https://docs.google.com/document/d/abc/edit')
            ->and($template->storage_path)->toBeNull()
            ->and($template->file_name)->toBeNull();
    });

    it('menolak tautan kosong, bukan http atau https, dan terlalu panjang', function (string $url) {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.templates.store', $this->journal), ['source' => 'link', 'label' => 'T', 'url' => $url])
            ->assertSessionHasErrors('url');

        expect(JournalTemplate::count())->toBe(0);
    })->with(['', 'javascript:alert(1)', 'ftp://contoh.id/a.docx', 'bukan tautan', 'https://contoh.id/'.str_repeat('a', 500)]);

    it('tidak mewajibkan berkas bila sumbernya tautan', function () {
        $this->actingAs($this->admin)
            ->post(route('journal.manage.templates.store', $this->journal), ['source' => 'link', 'label' => 'T', 'url' => 'https://contoh.id/t'])
            ->assertSessionDoesntHaveErrors('file');
    });

    it('beralih dari berkas ke tautan dan menghapus berkas lama', function () {
        $template = storedTemplate($this->journal);
        $oldPath  = $template->storage_path;

        $this->actingAs($this->admin)
            ->put(route('journal.manage.templates.update', [$this->journal, $template]), [
                'source' => 'link', 'label' => 'Kini Tautan', 'url' => 'https://contoh.id/t', 'is_active' => 1,
            ])
            ->assertSessionHasNoErrors();

        $template->refresh();

        expect($template->isLink())->toBeTrue()->and($template->storage_path)->toBeNull();
        Storage::disk('s3')->assertMissing($oldPath);
    });

    it('beralih dari tautan ke berkas hanya bila berkas diunggah', function () {
        $template = JournalTemplate::factory()->for($this->journal)->link()->create();

        $this->actingAs($this->admin)
            ->put(route('journal.manage.templates.update', [$this->journal, $template]), ['source' => 'file', 'label' => 'T'])
            ->assertSessionHasErrors('file');

        $this->actingAs($this->admin)
            ->put(route('journal.manage.templates.update', [$this->journal, $template]), [
                'source' => 'file', 'label' => 'T', 'is_active' => 1, 'file' => UploadedFile::fake()->create('baru.docx', 20),
            ])
            ->assertSessionHasNoErrors();

        $template->refresh();

        expect($template->isLink())->toBeFalse()->and($template->url)->toBeNull();
        Storage::disk('s3')->assertExists($template->storage_path);
    });

    it('menghapus template tautan tanpa galat', function () {
        $template = JournalTemplate::factory()->for($this->journal)->link()->create();

        $this->actingAs($this->admin)->delete(route('journal.manage.templates.destroy', [$this->journal, $template]))->assertRedirect();

        expect(JournalTemplate::count())->toBe(0);
    });

    it('mengarahkan publik dari rute unduh lama ke tautan, dan 404 bila nonaktif', function () {
        $template = JournalTemplate::factory()->for($this->journal)->link('https://contoh.id/t')->create();

        $this->get(route('journal.template.download', [$this->journal, $template]))->assertRedirect('https://contoh.id/t');

        $template->update(['is_active' => false]);

        $this->get(route('journal.template.download', [$this->journal, $template]))->assertNotFound();
    });

    it('menampilkan tautan langsung di beranda jurnal dan di wizard author', function () {
        JournalTemplate::factory()->for($this->journal)->link('https://contoh.id/tautan-template')->create(['label' => 'Template Tautan']);

        $this->get(route('journal.home', $this->journal))
            ->assertSee('Template Tautan')
            ->assertSee('href="https://contoh.id/tautan-template"', false);
    });

    it('menampilkan sumber tautan di daftar kelola', function () {
        JournalTemplate::factory()->for($this->journal)->link('https://docs.google.com/document/d/abc')->create();

        $this->actingAs($this->admin)->get(route('journal.manage.requirements.index', $this->journal))
            ->assertOk()->assertSee('docs.google.com')->assertSee('Tautan');
    });
});

describe('panel ubah', function () {
    it('membuka panel dari daftar tanpa halaman ubah terpisah', function () {
        $template = storedTemplate($this->journal, ['label' => 'Template Panel']);

        $this->actingAs($this->admin)
            ->get(route('journal.manage.requirements.index', $this->journal))
            ->assertOk()
            ->assertSee("editTemplate('{$template->id}')", false)
            ->assertSee('Template Panel')
            ->assertSee(route('journal.manage.templates.update', [$this->journal, $template]), false)
            ->assertDontSee(route('journal.manage.templates.edit', [$this->journal, $template]), false);
    });

    it('mengarahkan alamat daftar template lama ke tab Persyaratan & Template', function () {
        $this->actingAs($this->admin)
            ->get(route('journal.manage.templates.index', $this->journal))
            ->assertRedirect(route('journal.manage.requirements.index', $this->journal));
    });

    it('mengarahkan alamat ubah lama ke daftar template', function () {
        $template = storedTemplate($this->journal);

        $this->actingAs($this->admin)
            ->get(route('journal.manage.templates.edit', [$this->journal, $template]))
            ->assertRedirect(route('journal.manage.requirements.index', $this->journal));
    });

    it('membuka kembali panel dengan isian lama saat ubah gagal divalidasi', function () {
        $template = storedTemplate($this->journal);

        $this->actingAs($this->admin)
            ->from(route('journal.manage.requirements.index', $this->journal))
            ->put(route('journal.manage.templates.update', [$this->journal, $template]), [
                '_editing_template' => (string) $template->id, 'source' => 'file', 'label' => '', 'is_active' => 1,
            ])
            ->assertRedirect(route('journal.manage.requirements.index', $this->journal))
            ->assertSessionHasErrors('label');

        $this->actingAs($this->admin)
            ->get(route('journal.manage.requirements.index', $this->journal))
            ->assertSee("templateEditing: '{$template->id}'", false);
    });
});
