<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionFile;
use App\Services\CrossrefXml;
use Illuminate\Support\Facades\Storage;

const CC_BY    = 'https://creativecommons.org/licenses/by/4.0/';
const CC_BY_NC = 'https://creativecommons.org/licenses/by-nc/4.0/';

beforeEach(function () {
    $this->journal = Journal::factory()->create(['license_url' => CC_BY]);
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
    $this->author  = userWithRole(RoleSlug::Author, $this->journal);
    $this->draft   = Submission::factory()->create(['journal_id' => $this->journal->id, 'author_id' => $this->author->id]);
});

/** Draft yang memenuhi semua syarat kirim, dengan lisensi yang disetujui sesuai isian. */
function licensedDraft(Journal $journal, $author, ?string $licenseUrl): Submission
{
    $draft = Submission::factory()->create([
        'journal_id'             => $journal->id,
        'author_id'              => $author->id,
        'title'                  => 'Mikrohidro untuk Desa',
        'abstract'               => 'Abstrak lengkap.',
        'keywords'               => ['energi', 'desa', 'mikrohidro'],
        'requirements_agreed_at' => now(),
        'requirements_snapshot'  => [],
        'license_url'            => $licenseUrl,
        'copyright_holder'       => $journal->fresh()->copyright_holder,
    ]);
    SubmissionFile::factory()->for($draft)->create(['uploaded_by' => $author->id]);
    $draft->ensureSubmitterContributor();

    return $draft;
}

describe('pengaturan jurnal', function () {
    it('menetapkan dan menghapus lisensi artikel lewat Atur Jurnal', function () {
        $url     = route('journal.manage.settings.update', $this->journal);
        $payload = ['name' => $this->journal->name, 'contact_email' => 'redaksi@example.test', 'accepting_submissions' => '1'];

        $this->actingAs($this->admin)->put($url, $payload + ['license_url' => CC_BY_NC])->assertSessionHasNoErrors();
        expect($this->journal->fresh()->license_url)->toBe(CC_BY_NC);

        $this->actingAs($this->admin)->put($url, $payload + ['license_url' => ''])->assertSessionHasNoErrors();
        expect($this->journal->fresh()->license_url)->toBeNull();
    });

    it('menetapkan pemegang hak cipta, bawaannya penulis', function () {
        expect($this->journal->fresh()->copyright_holder)->toBe(Journal::COPYRIGHT_AUTHOR);

        $this->actingAs($this->admin)
            ->put(route('journal.manage.settings.update', $this->journal), [
                'name' => $this->journal->name, 'contact_email' => 'redaksi@example.test', 'license_url' => CC_BY, 'copyright_holder' => 'journal',
            ])
            ->assertSessionHasNoErrors();

        expect($this->journal->fresh()->copyright_holder)->toBe(Journal::COPYRIGHT_JOURNAL);

        $this->actingAs($this->admin)
            ->put(route('journal.manage.settings.update', $this->journal), [
                'name' => $this->journal->name, 'contact_email' => 'redaksi@example.test', 'copyright_holder' => 'penerbit',
            ])
            ->assertSessionHasErrors('copyright_holder');
    });

    it('menolak lisensi di luar daftar', function () {
        $this->actingAs($this->admin)
            ->put(route('journal.manage.settings.update', $this->journal), [
                'name' => $this->journal->name, 'contact_email' => 'redaksi@example.test', 'license_url' => 'https://example.com/lisensi',
            ])
            ->assertSessionHasErrors('license_url');

        expect($this->journal->fresh()->license_url)->toBe(CC_BY);
    });

    it('menampilkan lisensi jurnal di beranda publik', function () {
        $this->get(route('journal.home', $this->journal))->assertSee('Lisensi: CC BY 4.0');

        $this->journal->update(['license_url' => null]);

        $this->get(route('journal.home', $this->journal))->assertDontSee('Lisensi:');
    });
});

describe('form jurnal Admin Sistem', function () {
    beforeEach(function () {
        $this->systemAdmin = userWithRole(RoleSlug::SystemAdmin);
    });

    it('menampilkan dan menyimpan lisensi serta pemegang hak cipta', function () {
        $this->actingAs($this->systemAdmin)
            ->get(route('admin.journals.show', $this->journal))
            ->assertOk()
            ->assertSee('name="license_url"', false)
            ->assertSee('name="copyright_holder"', false);

        $this->actingAs($this->systemAdmin)
            ->put(route('admin.journals.update', $this->journal), [
                'name'             => $this->journal->name,
                'slug'             => $this->journal->slug,
                'status'           => $this->journal->status,
                'contact_email'    => 'redaksi@example.test',
                'license_url'      => CC_BY_NC,
                'copyright_holder' => 'journal',
            ])
            ->assertSessionHasNoErrors();

        expect($this->journal->fresh())
            ->license_url->toBe(CC_BY_NC)
            ->copyright_holder->toBe(Journal::COPYRIGHT_JOURNAL);
    });

    it('membuat jurnal baru dengan lisensi dan hak cipta pada penulis secara bawaan', function () {
        $this->actingAs($this->systemAdmin)
            ->post(route('admin.journals.store'), [
                'name'          => 'Jurnal Berlisensi', 'slug' => 'jurnal-berlisensi', 'status' => 'pending_config',
                'contact_email' => 'redaksi@example.test', 'license_url' => CC_BY,
            ])
            ->assertSessionHasNoErrors();

        expect(Journal::where('slug', 'jurnal-berlisensi')->first())
            ->license_url->toBe(CC_BY)
            ->copyright_holder->toBe(Journal::COPYRIGHT_AUTHOR);
    });

    it('menolak lisensi dan pemegang hak cipta di luar daftar', function () {
        $this->actingAs($this->systemAdmin)
            ->put(route('admin.journals.update', $this->journal), [
                'name'          => $this->journal->name, 'slug' => $this->journal->slug, 'status' => $this->journal->status,
                'contact_email' => 'redaksi@example.test', 'license_url' => 'https://example.com/lisensi', 'copyright_holder' => 'penerbit',
            ])
            ->assertSessionHasErrors(['license_url', 'copyright_holder']);
    });
});

describe('persetujuan author di langkah Persyaratan', function () {
    it('menampilkan pernyataan lisensi jurnal dengan tautan ketentuannya', function () {
        $this->actingAs($this->author)
            ->get(route('wizard.requirements', $this->draft))
            ->assertOk()
            ->assertSee('artikelnya dirilis di bawah lisensi CC BY 4.0')
            ->assertSee(CC_BY);
    });

    it('tidak menampilkan pernyataan lisensi bila jurnal belum menetapkannya', function () {
        $this->journal->update(['license_url' => null]);

        $this->actingAs($this->author)
            ->get(route('wizard.requirements', $this->draft))
            ->assertDontSee('Lisensi dan hak cipta');
    });

    it('menolak melanjutkan bila lisensi tidak disetujui dan tidak menyimpan apa pun', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), [])
            ->assertSessionHasErrors('agree_license');

        $draft = $this->draft->fresh();
        expect($draft->requirements_agreed_at)->toBeNull()
            ->and($draft->license_url)->toBeNull();
    });

    it('mencatat lisensi yang disetujui pada naskah', function () {
        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), ['agree_license' => '1'])
            ->assertRedirect(route('wizard.upload', $this->draft));

        expect($this->draft->fresh())
            ->license_url->toBe(CC_BY)
            ->copyright_holder->toBe(Journal::COPYRIGHT_AUTHOR);

        $this->actingAs($this->author)
            ->get(route('wizard.requirements', $this->draft))
            ->assertViewHas('licenseAgreed', true);
    });

    it('menyebut jurnal sebagai pemegang hak cipta bila jurnal memilihnya', function () {
        $this->journal->update(['copyright_holder' => Journal::COPYRIGHT_JOURNAL]);

        $this->actingAs($this->author)
            ->get(route('wizard.requirements', $this->draft))
            ->assertSee('dengan hak cipta dipegang '.$this->journal->name);
    });

    it('tidak mencatat lisensi bila jurnal belum menetapkannya', function () {
        $this->journal->update(['license_url' => null]);

        $this->actingAs($this->author)
            ->post(route('wizard.requirements.agree', $this->draft), [])
            ->assertSessionHasNoErrors();

        expect($this->draft->fresh()->license_url)->toBeNull();
    });
});

describe('pengiriman naskah', function () {
    it('menghalangi pengiriman bila lisensi jurnal diganti setelah author menyetujui', function () {
        $draft = licensedDraft($this->journal, $this->author, CC_BY);
        $this->journal->update(['license_url' => CC_BY_NC]);

        $this->actingAs($this->author)
            ->post(route('wizard.submit', $draft))
            ->assertRedirect(route('wizard.confirm', $draft))
            ->assertSessionHasErrors('submit');

        expect($draft->fresh()->status)->toBe(SubmissionStatus::Draft);
    });

    it('menghalangi pengiriman bila pemegang hak cipta diganti setelah author menyetujui', function () {
        $draft = licensedDraft($this->journal, $this->author, CC_BY);
        $this->journal->update(['copyright_holder' => Journal::COPYRIGHT_JOURNAL]);

        $this->actingAs($this->author)
            ->post(route('wizard.submit', $draft))
            ->assertSessionHasErrors('submit');
    });

    it('mengirim naskah yang sudah menyetujui lisensi jurnal', function () {
        $draft = licensedDraft($this->journal, $this->author, CC_BY);

        $this->actingAs($this->author)->post(route('wizard.submit', $draft))->assertRedirect(route('wizard.done', $draft));

        expect($draft->fresh()->status)->toBe(SubmissionStatus::Submitted);
    });
});

describe('metadata production', function () {
    beforeEach(function () {
        Storage::fake('s3');

        $this->sectionEd  = userWithRole(RoleSlug::SectionEditor, $this->journal);
        $this->production = Submission::factory()->submitted()->create([
            'journal_id'        => $this->journal->id,
            'status'            => SubmissionStatus::InProduction,
            'current_stage'     => 'production',
            'section_editor_id' => $this->sectionEd->id,
            'license_url'       => CC_BY,
        ]);
        $this->metadataUrl = route('journal.editorial.production.metadata.update', [$this->journal, $this->production]);
    });

    it('selalu memakai lisensi yang disetujui author, apa pun isian SE', function () {
        $this->actingAs($this->sectionEd)
            ->put($this->metadataUrl, ['language' => 'id', 'license_url' => CC_BY_NC])
            ->assertSessionHasNoErrors();

        expect(ArticleMetadata::where('submission_id', $this->production->id)->value('license_url'))->toBe(CC_BY);
    });

    it('menampilkan lisensi tersetujui sebagai teks, bukan pilihan', function () {
        $this->actingAs($this->sectionEd)
            ->get(route('journal.editorial.assigned.show', [$this->journal, $this->production]))
            ->assertOk()
            ->assertSee('Disetujui author saat mengirim naskah')
            ->assertDontSee('name="license_url"', false);
    });

    it('tetap memakai pilihan SE untuk naskah tanpa lisensi tersetujui', function () {
        $this->production->update(['license_url' => null]);

        $this->actingAs($this->sectionEd)
            ->put($this->metadataUrl, ['language' => 'id', 'license_url' => CC_BY_NC])
            ->assertSessionHasNoErrors();

        expect(ArticleMetadata::where('submission_id', $this->production->id)->value('license_url'))->toBe(CC_BY_NC);
    });
});

describe('artikel terbit', function () {
    beforeEach(function () {
        $this->journal->update(['status' => 'active']);
        $this->issue   = Issue::factory()->published()->create(['journal_id' => $this->journal->id, 'year' => 2026]);
        $this->article = Submission::factory()->create([
            'journal_id'       => $this->journal->id,
            'title'            => 'Artikel Berlisensi',
            'status'           => SubmissionStatus::Published,
            'published_at'     => '2026-06-01 02:00:00',
            'license_url'      => CC_BY,
            'copyright_holder' => Journal::COPYRIGHT_AUTHOR,
        ]);
        SubmissionAuthor::factory()->create(['submission_id' => $this->article->id, 'author_name' => 'Budi Santoso', 'author_order' => 1]);
        SubmissionAuthor::factory()->create(['submission_id' => $this->article->id, 'author_name' => 'Siti Aminah', 'author_order' => 2]);
        IssueArticle::factory()->create(['issue_id' => $this->issue->id, 'submission_id' => $this->article->id]);
        $this->metadata = ArticleMetadata::factory()->create(['submission_id' => $this->article->id, 'license_url' => CC_BY, 'doi' => '10.12345/jti.2026.0001']);
    });

    it('menampilkan pemegang hak cipta penulis bersama lisensinya', function () {
        $this->get(route('journal.article', [$this->journal, $this->article->id]))
            ->assertOk()
            ->assertSee('© 2026 Budi Santoso, Siti Aminah')
            ->assertSee('diterbitkan di bawah lisensi');
    });

    it('memakai pemegang hak cipta yang disetujui, bukan pengaturan jurnal terbaru', function () {
        $this->journal->update(['copyright_holder' => Journal::COPYRIGHT_JOURNAL]);

        expect($this->article->fresh()->copyrightNotice())->toBe('© 2026 Budi Santoso, Siti Aminah');

        $this->article->update(['copyright_holder' => Journal::COPYRIGHT_JOURNAL]);

        expect($this->article->fresh()->copyrightNotice())->toBe('© 2026 '.$this->journal->name);
    });

    it('mengirim lisensi dan penanda bebas dibaca ke Crossref sebelum doi_data', function () {
        $xml = app(CrossrefXml::class)->build($this->article, $this->metadata, $this->issue->fresh(), $this->journal->fresh());

        $document = new DOMDocument;
        $document->loadXML($xml);
        $path = new DOMXPath($document);
        $path->registerNamespace('cr', 'http://www.crossref.org/schema/5.3.1');
        $path->registerNamespace('ai', 'http://www.crossref.org/AccessIndicators.xsd');

        $license = $path->query('//cr:journal_article/ai:program[@name="AccessIndicators"]/ai:license_ref')->item(0);

        expect($license?->textContent)->toBe(CC_BY)
            ->and($license->getAttribute('applies_to'))->toBe('vor')
            ->and($path->query('//ai:program/ai:free_to_read')->length)->toBe(1)
            ->and($path->query('//cr:journal_article/ai:program/following-sibling::cr:doi_data')->length)->toBe(1);
    });

    it('tidak menulis AccessIndicators bila lisensi artikel kosong', function () {
        $this->metadata->update(['license_url' => null]);

        $xml = app(CrossrefXml::class)->build($this->article, $this->metadata->fresh(), $this->issue->fresh(), $this->journal->fresh());

        expect($xml)->not->toContain('AccessIndicators');
    });
});
