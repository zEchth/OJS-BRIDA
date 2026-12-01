<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan riwayat naskah. Tambah-saja: tidak pernah diubah, jadi tanpa updated_at. */
class SubmissionLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * Aksi yang boleh dilihat author beserta labelnya (daftar putih: aksi lain, termasuk aksi baru
     * yang belum terdaftar, otomatis tersembunyi). Yang tampil hanya label tetap, tanggal, dan
     * perpindahan status; identitas reviewer dan catatan internal editor tidak pernah ikut.
     */
    public const AUTHOR_VISIBLE = [
        'submitted'         => 'Naskah dikirim',
        'sent_to_review'    => 'Diteruskan ke review',
        'returned_for_fix'  => 'Dikembalikan untuk diperbaiki',
        'fix_files_changed' => 'Berkas diperbaiki',
        'resubmitted'       => 'Naskah dikirim ulang',
        'desk_rejected'     => 'Ditolak pada tahap screening',
        'decision_made'     => 'Keputusan editorial',
        'revision_uploaded' => 'Revisi dikirim',
        'scheduled'         => 'Dijadwalkan terbit',
        'published'         => 'Naskah diterbitkan',
        'withdrawn'         => 'Naskah ditarik',
        'terminated'        => 'Naskah dihentikan oleh editor',
    ];

    /** Label riwayat di sisi editorial (EIC dan Section Editor): aksi author ditambah aksi internal. */
    public const EDITORIAL_LABELS = self::AUTHOR_VISIBLE + [
        'reviewer_invited'            => 'Reviewer diundang',
        'reviewer_accepted'           => 'Reviewer menerima undangan',
        'reviewer_declined'           => 'Reviewer menolak undangan',
        'review_submitted'            => 'Review dikirim',
        'review_updated'              => 'Review diperbarui',
        'deadline_extended'           => 'Tenggat diperpanjang',
        'editor_reassigned'           => 'Section Editor diganti',
        'reviewer_cancelled'          => 'Undangan reviewer dibatalkan',
        'reviewer_invitation_expired' => 'Undangan reviewer dibatalkan otomatis (lewat batas jawab)',
        'recommendation_sent'         => 'Rekomendasi dikirim ke EIC',
        'revision_checked'            => 'Revisi diperiksa',
        'copyedit_assigned'           => 'Copy Editor ditugaskan',
        'copyedit_reassigned'         => 'Copy Editor diganti',
        'copyedit_sent'               => 'Hasil sunting dikirim ke author',
        'copyedit_author_responded'   => 'Author menjawab hasil sunting',
        'copyedit_revision_sent'      => 'Perbaikan sunting dikirim ke Section Editor',
        'copyedit_completed'          => 'Copyediting selesai',
        'production_galley_added'     => 'Galley diunggah',
        'production_galley_removed'   => 'Galley dihapus',
        'production_metadata_saved'   => 'Metadata artikel disimpan',
        'production_proof_sent'       => 'Galley dikirim ke author untuk diperiksa',
        'production_proof_responded'  => 'Author menjawab pemeriksaan galley',
        'issue_article_added'         => 'Dimasukkan ke edisi',
        'issue_article_removed'       => 'Dikeluarkan dari edisi',
        'unscheduled'                 => 'Jadwal terbit dibatalkan',
        'doi_requested'               => 'Pendaftaran DOI diminta',
        'doi_registered'              => 'DOI terdaftar di Crossref',
        'doi_tested'                  => 'DOI lolos uji Crossref',
        'doi_failed'                  => 'Pendaftaran DOI gagal',
        'doi_retry'                   => 'Pendaftaran DOI diulang',
    ];

    /** Aksi milik author sendiri; hanya untuk ini kolom description boleh ditampilkan ke author. */
    public const AUTHOR_OWN_ACTIONS = ['submitted', 'withdrawn', 'revision_uploaded'];

    protected $guarded = [];

    public function scopeVisibleToAuthor(Builder $query): Builder
    {
        return $query->whereIn('action', array_keys(self::AUTHOR_VISIBLE));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** Pelaku aksi; null untuk aksi otomatis sistem. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
