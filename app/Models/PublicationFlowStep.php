<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationFlowStep extends Model
{
    use HasFactory;

    public const MIN_STEPS = 1;

    public const MAX_STEPS = 8;

    /** Ikon yang boleh dipilih (semuanya ada di komponen x-icon). */
    public const ICONS = [
        'send'            => 'Pengiriman',
        'file-text'       => 'Dokumen',
        'clipboard-check' => 'Pemeriksaan',
        'users'           => 'Reviewer',
        'pen-line'        => 'Revisi',
        'check-circle'    => 'Disetujui',
        'layers'          => 'Produksi',
        'book-open'       => 'Terbit',
        'search'          => 'Pencarian',
        'mail'            => 'Surel',
        'clock'           => 'Waktu',
        'shield'          => 'Etika',
        'flag'            => 'Penanda',
        'zap'             => 'Cepat',
    ];

    /** Warna aksen (token palet proyek). */
    public const COLORS = [
        'gold' => ['label' => 'Emas', 'class' => 'bg-gold'],
        'navy' => ['label' => 'Biru tua', 'class' => 'bg-navy-soft'],
        'info' => ['label' => 'Biru', 'class' => 'bg-info'],
        'ok'   => ['label' => 'Hijau', 'class' => 'bg-ok'],
    ];

    protected $guarded = [];

    /**
     * Alur bawaan (empat langkah awal).
     *
     * @return list<array{title: string, description: string, icon: string, color: string}>
     */
    public static function defaults(): array
    {
        return [
            ['title' => 'Pengajuan', 'description' => 'Penulis mengirimkan manuskrip sesuai template dan fokus jurnal.', 'icon' => 'send', 'color' => 'info'],
            ['title' => 'Review', 'description' => 'Manuskrip direview oleh editor dan reviewer sesuai bidang keilmuan.', 'icon' => 'clipboard-check', 'color' => 'gold'],
            ['title' => 'Revisi', 'description' => 'Penulis memperbaiki manuskrip berdasarkan masukan reviewer.', 'icon' => 'pen-line', 'color' => 'navy'],
            ['title' => 'Publikasi', 'description' => 'Artikel dipublikasikan secara daring dan terindeks pada platform yang relevan.', 'icon' => 'book-open', 'color' => 'info'],
        ];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function colorClass(): string
    {
        return self::COLORS[$this->color]['class'] ?? self::COLORS['gold']['class'];
    }
}
