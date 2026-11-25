<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Melepas tautan akun pada baris co-author. Tautan itu dibuat otomatis dari email yang diketik author,
     * tanpa konfirmasi pemilik akun, padahal dipakai sebagai bukti konflik kepentingan yang mengecualikan
     * EIC, Section Editor, dan reviewer (temuan audit F05). Baris pengirim (user_id = author_id) tidak diubah.
     * Email co-author tetap tersimpan dan kini hanya menjadi tanda peringatan bagi editor.
     */
    public function up(): void
    {
        DB::table('submission_authors')
            ->whereNotNull('user_id')
            ->whereNotExists(fn ($query) => $query->select(DB::raw(1))
                ->from('submissions')
                ->whereColumn('submissions.id', 'submission_authors.submission_id')
                ->whereColumn('submissions.author_id', 'submission_authors.user_id'))
            ->update(['user_id' => null]);
    }

    /** Tautan lama tidak dipulihkan: tautan itu memang tidak terverifikasi. */
    public function down(): void
    {
        //
    }
};
